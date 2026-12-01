<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FinancialReportExcelService
{
    private const COLOR_BRAND        = '045D56';
    private const COLOR_BRAND_DARK   = '023B36';
    private const COLOR_BRAND_SOFT   = 'EBF7F5';
    private const COLOR_ZEBRA        = 'F8FAFA';
    private const COLOR_BORDER       = 'D5E1DD';
    private const COLOR_TEXT_DARK    = '0F172A';
    private const COLOR_TEXT_MUTED   = '475569';
    private const COLOR_INCOME_TEXT  = '047857';
    private const COLOR_INCOME_FILL  = 'ECFDF5';
    private const COLOR_EXPENSE_TEXT = 'BE123C';
    private const COLOR_EXPENSE_FILL = 'FFF1F2';
    private const COLOR_WARN_TEXT    = 'B45309';
    private const COLOR_WARN_FILL    = 'FEF3C7';

    private const FMT_RUPIAH  = '"Rp "#,##0;-"Rp "#,##0;"-"';
    private const FMT_PERCENT = '0.0%';
    private const FMT_NUMBER  = '#,##0.##';

    public function __construct(private readonly CashFlowService $cashFlowService)
    {
    }

    /**
     * Build the full 4-sheet professional Excel workbook and return binary XLSX content + filename.
     *
     * @return array{spreadsheet: Spreadsheet, filename: string, content: string}
     */
    public function generate(?string $period = 'all', ?string $startDate = null, ?string $endDate = null): array
    {
        $report = $this->cashFlowService->buildReport($period, $startDate, $endDate);
        $companyName = strtoupper((string) Setting::get('company_name', 'NK BAROKAH TENDA'));
        $periodLabel = $report['period']['label_id'];
        $generatedAt = Carbon::now()->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator($companyName)
            ->setLastModifiedBy($companyName)
            ->setTitle("Laporan Keuangan & Arus Kas - {$companyName}")
            ->setSubject("Periode {$periodLabel}")
            ->setDescription('Laporan keuangan resmi: Ringkasan Keuangan, Arus Kas, Daftar Invoice, dan Rekap Upah Kru.');

        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $spreadsheet->getDefaultStyle()->getFont()->getColor()->setARGB('FF' . self::COLOR_TEXT_DARK);

        // Create all 4 sheets in logical presentation order
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Ringkasan Keuangan');

        $ledgerSheet = $spreadsheet->createSheet();
        $ledgerSheet->setTitle('Arus Kas');

        $invoiceSheet = $spreadsheet->createSheet();
        $invoiceSheet->setTitle('Daftar Invoice');

        $wagesSheet = $spreadsheet->createSheet();
        $wagesSheet->setTitle('Upah Kru');

        // Populate detail sheets first so Summary Sheet can link exact formula ranges
        $ledgerLastRow  = $this->buildLedgerSheet($ledgerSheet, $report['transactions'], $companyName, $periodLabel, $generatedAt);
        $invoiceLastRow = $this->buildInvoicesSheet($invoiceSheet, $report['invoices'], $companyName, $periodLabel, $generatedAt);
        $wagesLastRow   = $this->buildCrewWagesSheet($wagesSheet, $report['crew_wages'], $companyName, $periodLabel, $generatedAt);

        $this->buildSummarySheet(
            $summarySheet,
            $report,
            $companyName,
            $periodLabel,
            $generatedAt,
            $ledgerLastRow,
            $invoiceLastRow,
            $wagesLastRow
        );

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(true);

        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        $dateSuffix = Carbon::now()->format('Y-m-d');
        $periodSlug = match ($report['period']['period']) {
            'this_month' => 'Bulan-Ini',
            'last_month' => 'Bulan-Lalu',
            'this_year'  => 'Tahun-' . Carbon::now()->year,
            'custom'     => 'Custom',
            default      => 'Semua-Periode',
        };

        $filename = "Laporan-Keuangan-NK-Barokah-{$periodSlug}-{$dateSuffix}.xlsx";

        return [
            'spreadsheet' => $spreadsheet,
            'filename'    => $filename,
            'content'     => $content,
        ];
    }

    private function buildSummarySheet(
        Worksheet $sheet,
        array $report,
        string $companyName,
        string $periodLabel,
        string $generatedAt,
        int $ledgerLastRow,
        int $invoiceLastRow,
        int $wagesLastRow
    ): void {
        $this->applyBanner(
            $sheet,
            'F',
            $companyName,
            'LAPORAN KEUANGAN & ARUS KAS (CASH FLOW STATEMENT)',
            "Periode: {$periodLabel}   •   Dicetak: {$generatedAt}"
        );

        $row = 5;

        // ------------------------------------------------------------------
        // SECTION 1: IKHTISAR KEUANGAN UTAMA (LIVE CROSS-SHEET FORMULAS)
        // ------------------------------------------------------------------
        $this->applySectionHeader($sheet, $row, 'A', 'F', '1. IKHTISAR KEUANGAN UTAMA');
        $row++;

        $this->applyTableHeader($sheet, $row, [
            'A' => 'No',
            'B' => 'Indikator Keuangan',
            'C' => 'Nominal (Rp)',
            'D' => 'Keterangan',
        ], 'F');
        $sheet->mergeCells("D{$row}:F{$row}");
        $row++;

        $inFormula       = $ledgerLastRow >= 6 ? "=SUM('Arus Kas'!G6:G{$ledgerLastRow})" : 0;
        $outFormula      = $ledgerLastRow >= 6 ? "=SUM('Arus Kas'!H6:H{$ledgerLastRow})" : 0;
        $billedFormula   = $invoiceLastRow >= 6 ? "=SUM('Daftar Invoice'!F6:F{$invoiceLastRow})" : 0;
        $receivFormula   = $invoiceLastRow >= 6 ? "=SUM('Daftar Invoice'!H6:H{$invoiceLastRow})" : 0;
        $unpaidWageForm  = $wagesLastRow >= 6 ? "=SUMIF('Upah Kru'!I6:I{$wagesLastRow},\"Belum Dibayar\",'Upah Kru'!H6:H{$wagesLastRow})" : 0;

        $kpiStartRow = $row;
        $inRow = $kpiStartRow;
        $outRow = $kpiStartRow + 1;
        $netRow = $kpiStartRow + 2;

        $kpiRows = [
            [
                'no'     => 1,
                'label'  => 'Total Pemasukan Kas (Cash In)',
                'value'  => $inFormula,
                'note'   => 'Pembayaran klien diterima + pemasukan operasional lainnya',
                'style'  => 'income',
            ],
            [
                'no'     => 2,
                'label'  => 'Total Pengeluaran Kas (Cash Out)',
                'value'  => $outFormula,
                'note'   => 'Upah kru yang sudah dibayar + biaya operasional lainnya',
                'style'  => 'expense',
            ],
            [
                'no'     => 3,
                'label'  => 'ARUS KAS BERSIH (NET CASH FLOW)',
                'value'  => "=C{$inRow}-C{$outRow}",
                'note'   => 'Selisih kas masuk dikurangi kas keluar pada periode ini',
                'style'  => 'highlight',
            ],
            [
                'no'     => 4,
                'label'  => 'Margin Arus Kas (%)',
                'value'  => "=IF(C{$inRow}>0,C{$netRow}/C{$inRow},0)",
                'note'   => 'Rasio arus kas bersih terhadap total pemasukan',
                'style'  => 'percent',
            ],
            [
                'no'     => 5,
                'label'  => 'Total Nilai Tagihan Klien (Gross Billed)',
                'value'  => $billedFormula,
                'note'   => 'Akumulasi nilai invoice aktif (tidak termasuk dibatalkan)',
                'style'  => 'normal',
            ],
            [
                'no'     => 6,
                'label'  => 'Piutang Klien Belum Lunas (Receivables)',
                'value'  => $receivFormula,
                'note'   => 'Sisa tagihan klien yang masih menunggu pelunasan',
                'style'  => 'warn',
            ],
            [
                'no'     => 7,
                'label'  => 'Kewajiban Upah Kru Belum Dibayar',
                'value'  => $unpaidWageForm,
                'note'   => 'Upah borongan tercatat yang belum dibayarkan ke kru',
                'style'  => 'warn',
            ],
        ];

        foreach ($kpiRows as $idx => $kpi) {
            $r = $row;
            $sheet->mergeCells("D{$r}:F{$r}");
            $sheet->setCellValue("A{$r}", $kpi['no']);
            $sheet->setCellValue("B{$r}", $kpi['label']);
            $sheet->setCellValue("C{$r}", $kpi['value']);
            $sheet->setCellValue("D{$r}", $kpi['note']);

            $sheet->getRowDimension($r)->setRowHeight($kpi['style'] === 'highlight' ? 25 : 21);
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode(
                $kpi['style'] === 'percent' ? self::FMT_PERCENT : self::FMT_RUPIAH
            );
            $sheet->getStyle("D{$r}:F{$r}")->getFont()->getColor()->setARGB('FF' . self::COLOR_TEXT_MUTED);

            $this->applyThinRowBorders($sheet, "A{$r}:F{$r}");

            if ($kpi['style'] === 'highlight') {
                $sheet->getStyle("A{$r}:F{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_BRAND_SOFT);
                $sheet->getStyle("A{$r}:C{$r}")->getFont()->setBold(true);
                $sheet->getStyle("C{$r}")->getFont()->setSize(11)->getColor()->setARGB('FF' . self::COLOR_BRAND);
            } elseif ($kpi['style'] === 'income') {
                $sheet->getStyle("C{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_INCOME_TEXT);
            } elseif ($kpi['style'] === 'expense') {
                $sheet->getStyle("C{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_EXPENSE_TEXT);
            } elseif ($kpi['style'] === 'warn') {
                $sheet->getStyle("C{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_WARN_TEXT);
            } elseif ($idx % 2 === 1) {
                $sheet->getStyle("A{$r}:F{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
            }

            $row++;
        }

        $row += 1;

        // ------------------------------------------------------------------
        // SECTION 2: RINCIAN PEMASUKAN PER KATEGORI
        // ------------------------------------------------------------------
        $row = $this->writeCategoryBlock(
            $sheet,
            $row,
            '2. RINCIAN PEMASUKAN PER KATEGORI',
            $report['categories_in'],
            self::COLOR_INCOME_TEXT
        );

        $row += 1;

        // ------------------------------------------------------------------
        // SECTION 3: RINCIAN PENGELUARAN PER KATEGORI
        // ------------------------------------------------------------------
        $row = $this->writeCategoryBlock(
            $sheet,
            $row,
            '3. RINCIAN PENGELUARAN PER KATEGORI',
            $report['categories_out'],
            self::COLOR_EXPENSE_TEXT
        );

        $row += 1;

        // ------------------------------------------------------------------
        // SECTION 4: REKAPITULASI BULANAN
        // ------------------------------------------------------------------
        $this->applySectionHeader($sheet, $row, 'A', 'F', '4. REKAPITULASI ARUS KAS BULANAN');
        $row++;

        $this->applyTableHeader($sheet, $row, [
            'A' => 'No',
            'B' => 'Bulan',
            'C' => 'Pemasukan (Rp)',
            'D' => 'Pengeluaran (Rp)',
            'E' => 'Arus Kas Bersih (Rp)',
            'F' => 'Margin (%)',
        ]);
        $row++;

        $monthlyStart = $row;
        if (empty($report['monthly'])) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada transaksi arus kas pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setARGB('FF' . self::COLOR_TEXT_MUTED);
            $sheet->getRowDimension($row)->setRowHeight(22);
            $this->applyThinRowBorders($sheet, "A{$row}:F{$row}");
            $row++;
        } else {
            foreach ($report['monthly'] as $i => $m) {
                $r = $row;
                $sheet->setCellValue("A{$r}", $i + 1);
                $sheet->setCellValue("B{$r}", $m['label_id']);
                $sheet->setCellValue("C{$r}", $m['cash_in']);
                $sheet->setCellValue("D{$r}", $m['cash_out']);
                $sheet->setCellValue("E{$r}", "=C{$r}-D{$r}");
                $sheet->setCellValue("F{$r}", "=IF(C{$r}>0,E{$r}/C{$r},0)");

                $sheet->getRowDimension($r)->setRowHeight(21);
                $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$r}:E{$r}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
                $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
                $sheet->getStyle("C{$r}")->getFont()->getColor()->setARGB('FF' . self::COLOR_INCOME_TEXT);
                $sheet->getStyle("D{$r}")->getFont()->getColor()->setARGB('FF' . self::COLOR_EXPENSE_TEXT);
                $sheet->getStyle("E{$r}")->getFont()->setBold(true);

                if ($i % 2 === 1) {
                    $sheet->getStyle("A{$r}:F{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
                }
                $this->applyThinRowBorders($sheet, "A{$r}:F{$r}");
                $row++;
            }

            $monthlyEnd = $row - 1;
            $sheet->mergeCells("A{$row}:B{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL KESELURUHAN');
            $sheet->setCellValue("C{$row}", "=SUM(C{$monthlyStart}:C{$monthlyEnd})");
            $sheet->setCellValue("D{$row}", "=SUM(D{$monthlyStart}:D{$monthlyEnd})");
            $sheet->setCellValue("E{$row}", "=C{$row}-D{$row}");
            $sheet->setCellValue("F{$row}", "=IF(C{$row}>0,E{$row}/C{$row},0)");
            $this->applyTotalRowStyle($sheet, $row, 'A', 'F');
            $sheet->getStyle("C{$row}:E{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
            $row++;
        }

        // Column widths & print setup
        $widths = ['A' => 6, 'B' => 36, 'C' => 22, 'D' => 22, 'E' => 22, 'F' => 16];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $this->configureSheetView($sheet, 'A5', true);
    }

    private function writeCategoryBlock(
        Worksheet $sheet,
        int $startRow,
        string $title,
        array $categories,
        string $amountColor
    ): int {
        $row = $startRow;
        $this->applySectionHeader($sheet, $row, 'A', 'F', $title);
        $row++;

        $this->applyTableHeader($sheet, $row, [
            'A' => 'No',
            'B' => 'Kategori',
            'C' => 'Jumlah Transaksi',
            'D' => 'Total Nominal (Rp)',
            'E' => 'Porsi (%)',
            'F' => 'Catatan',
        ]);
        $row++;

        if (empty($categories)) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setARGB('FF' . self::COLOR_TEXT_MUTED);
            $sheet->getRowDimension($row)->setRowHeight(21);
            $this->applyThinRowBorders($sheet, "A{$row}:F{$row}");
            return $row + 1;
        }

        $dataStart = $row;
        $totalRowExpected = $dataStart + count($categories);

        foreach ($categories as $i => $cat) {
            $r = $row;
            $sheet->setCellValue("A{$r}", $i + 1);
            $this->setSafeText($sheet, "B{$r}", (string) $cat['category']);
            $sheet->setCellValue("C{$r}", (int) $cat['count']);
            $sheet->setCellValue("D{$r}", (float) $cat['total']);
            $sheet->setCellValue("E{$r}", "=IF(\$D\${$totalRowExpected}>0,D{$r}/\$D\${$totalRowExpected},0)");
            $sheet->setCellValue("F{$r}", '');

            $sheet->getRowDimension($r)->setRowHeight(20);
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$r}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
            $sheet->getStyle("D{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . $amountColor);
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:F{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
            }
            $this->applyThinRowBorders($sheet, "A{$r}:F{$r}");
            $row++;
        }

        $dataEnd = $row - 1;
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'SUBTOTAL');
        $sheet->setCellValue("C{$row}", "=SUM(C{$dataStart}:C{$dataEnd})");
        $sheet->setCellValue("D{$row}", "=SUM(D{$dataStart}:D{$dataEnd})");
        $sheet->setCellValue("E{$row}", "=SUM(E{$dataStart}:E{$dataEnd})");
        $sheet->setCellValue("F{$row}", '');
        $this->applyTotalRowStyle($sheet, $row, 'A', 'F');
        $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);

        return $row + 1;
    }

    /**
     * Sheet 2: Buku Kas Umum (Arus Kas) — returns last data row index (< 6 if empty).
     */
    private function buildLedgerSheet(
        Worksheet $sheet,
        array $transactions,
        string $companyName,
        string $periodLabel,
        string $generatedAt
    ): int {
        $this->applyBanner(
            $sheet,
            'J',
            $companyName,
            'BUKU KAS UMUM — DETAIL ARUS KAS (CASH FLOW LEDGER)',
            "Periode: {$periodLabel}   •   Dicetak: {$generatedAt}"
        );

        $headerRow = 5;
        $this->applyTableHeader($sheet, $headerRow, [
            'A' => 'No',
            'B' => 'Tanggal',
            'C' => 'Referensi',
            'D' => 'Sumber',
            'E' => 'Kategori',
            'F' => 'Keterangan & Catatan',
            'G' => 'Pemasukan (Rp)',
            'H' => 'Pengeluaran (Rp)',
            'I' => 'Saldo Berjalan (Rp)',
            'J' => 'Metode',
        ]);

        $row = 6;
        if (empty($transactions)) {
            $sheet->mergeCells("A{$row}:J{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada data transaksi arus kas pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setARGB('FF' . self::COLOR_TEXT_MUTED);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $this->applyThinRowBorders($sheet, "A{$row}:J{$row}");
            $lastDataRow = 5;
        } else {
            $sourceLabels = [
                'booking'   => 'Invoice Klien',
                'crew_wage' => 'Upah Kru',
                'manual'    => 'Input Manual',
            ];
            $methodLabels = [
                'transfer' => 'Transfer Bank',
                'cash'     => 'Tunai / Cash',
                'qris'     => 'QRIS / E-Wallet',
            ];

            foreach ($transactions as $idx => $tx) {
                $r = $row;
                $desc = $tx['description'];
                if (!empty($tx['notes'])) {
                    $desc .= ' — ' . $tx['notes'];
                }

                $sheet->setCellValue("A{$r}", $idx + 1);
                $this->setSafeText($sheet, "B{$r}", (string) $tx['date_short_id']);
                $this->setSafeText($sheet, "C{$r}", (string) $tx['reference']);
                $this->setSafeText($sheet, "D{$r}", (string) ($sourceLabels[$tx['source']] ?? $tx['source']));
                $this->setSafeText($sheet, "E{$r}", (string) $tx['category']);
                $this->setSafeText($sheet, "F{$r}", (string) $desc);
                $sheet->setCellValue("G{$r}", $tx['cash_in'] > 0 ? $tx['cash_in'] : null);
                $sheet->setCellValue("H{$r}", $tx['cash_out'] > 0 ? $tx['cash_out'] : null);
                $sheet->setCellValue("I{$r}", $r === 6 ? "=G{$r}-H{$r}" : "=I" . ($r - 1) . "+G{$r}-H{$r}");
                $this->setSafeText($sheet, "J{$r}", (string) ($methodLabels[$tx['payment_method']] ?? ucfirst((string) $tx['payment_method'])));

                $sheet->getRowDimension($r)->setRowHeight(21);
                $sheet->getStyle("A{$r}:D{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("J{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$r}:I{$r}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);

                if ($tx['cash_in'] > 0) {
                    $sheet->getStyle("G{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_INCOME_TEXT);
                }
                if ($tx['cash_out'] > 0) {
                    $sheet->getStyle("H{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_EXPENSE_TEXT);
                }
                $sheet->getStyle("I{$r}")->getFont()->setBold(true);

                if ($idx % 2 === 1) {
                    $sheet->getStyle("A{$r}:J{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
                }
                $this->applyThinRowBorders($sheet, "A{$r}:J{$r}");
                $row++;
            }

            $lastDataRow = $row - 1;

            // Totals Row
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL ARUS KAS');
            $sheet->setCellValue("G{$row}", "=SUM(G6:G{$lastDataRow})");
            $sheet->setCellValue("H{$row}", "=SUM(H6:H{$lastDataRow})");
            $sheet->setCellValue("I{$row}", "=G{$row}-H{$row}");
            $sheet->setCellValue("J{$row}", '');
            $this->applyTotalRowStyle($sheet, $row, 'A', 'J');
            $sheet->getStyle("G{$row}:I{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);

            $sheet->setAutoFilter("A{$headerRow}:J{$lastDataRow}");
        }

        $widths = [
            'A' => 6,
            'B' => 14,
            'C' => 15,
            'D' => 15,
            'E' => 23,
            'F' => 42,
            'G' => 19,
            'H' => 19,
            'I' => 20,
            'J' => 15,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $this->configureSheetView($sheet, 'A6', true);

        return $lastDataRow;
    }

    /**
     * Sheet 3: Daftar Invoice Klien & Piutang — returns last data row index (< 6 if empty).
     */
    private function buildInvoicesSheet(
        Worksheet $sheet,
        array $invoices,
        string $companyName,
        string $periodLabel,
        string $generatedAt
    ): int {
        $this->applyBanner(
            $sheet,
            'J',
            $companyName,
            'DAFTAR INVOICE KLIEN & STATUS PEMBAYARAN',
            "Periode Acara: {$periodLabel}   •   Dicetak: {$generatedAt}"
        );

        $headerRow = 5;
        $this->applyTableHeader($sheet, $headerRow, [
            'A' => 'No',
            'B' => 'No. Invoice',
            'C' => 'Tanggal Acara',
            'D' => 'Nama Klien',
            'E' => 'Paket / Layanan',
            'F' => 'Total Tagihan (Rp)',
            'G' => 'Sudah Dibayar (Rp)',
            'H' => 'Sisa Piutang (Rp)',
            'I' => 'Status Booking',
            'J' => 'Status Invoice',
        ]);

        $row = 6;
        if (empty($invoices)) {
            $sheet->mergeCells("A{$row}:J{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada invoice pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setARGB('FF' . self::COLOR_TEXT_MUTED);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $this->applyThinRowBorders($sheet, "A{$row}:J{$row}");
            $lastDataRow = 5;
        } else {
            $bookingStatusMap = [
                'pending_verification' => 'Menunggu Konfirmasi',
                'confirmed'            => 'Terkonfirmasi',
                'completed'            => 'Selesai',
                'rejected'             => 'Dibatalkan',
            ];

            foreach ($invoices as $idx => $inv) {
                $r = $row;
                $isCancelled = $inv['status'] === 'rejected';

                $sheet->setCellValue("A{$r}", $idx + 1);
                $this->setSafeText($sheet, "B{$r}", '#' . $inv['invoice_number']);
                $this->setSafeText($sheet, "C{$r}", (string) $inv['event_date_label']);
                $this->setSafeText($sheet, "D{$r}", (string) $inv['customer_name']);
                $this->setSafeText($sheet, "E{$r}", (string) $inv['service_name']);
                $sheet->setCellValue("F{$r}", $isCancelled ? 0 : $inv['grand_total']);
                $sheet->setCellValue("G{$r}", $inv['amount_paid']);
                $sheet->setCellValue("H{$r}", $inv['remaining_balance']);
                $this->setSafeText($sheet, "I{$r}", (string) ($bookingStatusMap[$inv['status']] ?? $inv['status']));
                $this->setSafeText($sheet, "J{$r}", (string) $inv['invoice_status']);

                $sheet->getRowDimension($r)->setRowHeight(21);
                $sheet->getStyle("A{$r}:C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$r}:J{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$r}:H{$r}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);

                if ($idx % 2 === 1) {
                    $sheet->getStyle("A{$r}:I{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
                }

                // Status Pill Color on Column J
                $statusFill = match ($inv['invoice_status']) {
                    'Lunas'        => [self::COLOR_INCOME_FILL, self::COLOR_INCOME_TEXT],
                    'Belum Lunas', 'Menunggu Verifikasi' => [self::COLOR_WARN_FILL, self::COLOR_WARN_TEXT],
                    default        => [self::COLOR_EXPENSE_FILL, self::COLOR_EXPENSE_TEXT],
                };
                $sheet->getStyle("J{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . $statusFill[0]);
                $sheet->getStyle("J{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . $statusFill[1]);

                $this->applyThinRowBorders($sheet, "A{$r}:J{$r}");
                $row++;
            }

            $lastDataRow = $row - 1;

            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL INVOICE & PIUTANG');
            $sheet->setCellValue("F{$row}", "=SUM(F6:F{$lastDataRow})");
            $sheet->setCellValue("G{$row}", "=SUM(G6:G{$lastDataRow})");
            $sheet->setCellValue("H{$row}", "=SUM(H6:H{$lastDataRow})");
            $sheet->mergeCells("I{$row}:J{$row}");
            $this->applyTotalRowStyle($sheet, $row, 'A', 'J');
            $sheet->getStyle("F{$row}:H{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);

            $sheet->setAutoFilter("A{$headerRow}:J{$lastDataRow}");
        }

        $widths = [
            'A' => 6,
            'B' => 15,
            'C' => 15,
            'D' => 28,
            'E' => 24,
            'F' => 20,
            'G' => 20,
            'H' => 19,
            'I' => 20,
            'J' => 21,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $this->configureSheetView($sheet, 'A6', true);

        return $lastDataRow;
    }

    /**
     * Sheet 4: Rekap Upah Kru — returns last data row index (< 6 if empty).
     */
    private function buildCrewWagesSheet(
        Worksheet $sheet,
        array $wages,
        string $companyName,
        string $periodLabel,
        string $generatedAt
    ): int {
        $this->applyBanner(
            $sheet,
            'K',
            $companyName,
            'REKAPITULASI UPAH BORONGAN KRU (INTERNAL)',
            "Periode: {$periodLabel}   •   Dicetak: {$generatedAt}"
        );

        $headerRow = 5;
        $this->applyTableHeader($sheet, $headerRow, [
            'A' => 'No',
            'B' => 'No. Invoice',
            'C' => 'Nama Klien',
            'D' => 'Jenis Pekerjaan / Tenda',
            'E' => 'Dimensi',
            'F' => 'Luas / Qty',
            'G' => 'Tarif / Satuan (Rp)',
            'H' => 'Subtotal (Rp)',
            'I' => 'Status Bayar',
            'J' => 'Tanggal Bayar',
            'K' => 'Catatan',
        ]);

        $row = 6;
        if (empty($wages)) {
            $sheet->mergeCells("A{$row}:K{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada catatan upah kru pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setARGB('FF' . self::COLOR_TEXT_MUTED);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $this->applyThinRowBorders($sheet, "A{$row}:K{$row}");
            $lastDataRow = 5;
        } else {
            foreach ($wages as $idx => $w) {
                $r = $row;
                $sheet->setCellValue("A{$r}", $idx + 1);
                $this->setSafeText($sheet, "B{$r}", '#' . $w['invoice_number']);
                $this->setSafeText($sheet, "C{$r}", (string) $w['customer_name']);
                $this->setSafeText($sheet, "D{$r}", (string) $w['wage_type_name']);
                $this->setSafeText($sheet, "E{$r}", (string) $w['dimension_label']);
                $sheet->setCellValue("F{$r}", $w['meters']);
                $sheet->setCellValue("G{$r}", $w['rate_per_meter']);
                $sheet->setCellValue("H{$r}", "=ROUND(F{$r}*G{$r},0)");
                $this->setSafeText($sheet, "I{$r}", $w['is_paid'] ? 'Sudah Dibayar' : 'Belum Dibayar');
                $this->setSafeText($sheet, "J{$r}", (string) $w['paid_at_label']);
                $this->setSafeText($sheet, "K{$r}", (string) ($w['notes'] ?: '-'));

                $sheet->getRowDimension($r)->setRowHeight(21);
                $sheet->getStyle("A{$r}:B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$r}:F{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$r}:J{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode(self::FMT_NUMBER);
                $sheet->getStyle("G{$r}:H{$r}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
                $sheet->getStyle("H{$r}")->getFont()->setBold(true);

                if ($idx % 2 === 1) {
                    $sheet->getStyle("A{$r}:H{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
                    $sheet->getStyle("J{$r}:K{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ZEBRA);
                }

                $fill = $w['is_paid'] ? self::COLOR_INCOME_FILL : self::COLOR_WARN_FILL;
                $text = $w['is_paid'] ? self::COLOR_INCOME_TEXT : self::COLOR_WARN_TEXT;
                $sheet->getStyle("I{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . $fill);
                $sheet->getStyle("I{$r}")->getFont()->setBold(true)->getColor()->setARGB('FF' . $text);

                $this->applyThinRowBorders($sheet, "A{$r}:K{$r}");
                $row++;
            }

            $lastDataRow = $row - 1;

            // Summary Footer Rows
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL UPAH KRU TERCATAT');
            $sheet->setCellValue("H{$row}", "=SUM(H6:H{$lastDataRow})");
            $sheet->mergeCells("I{$row}:K{$row}");
            $this->applyTotalRowStyle($sheet, $row, 'A', 'K');
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
            $row++;

            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Sudah Dibayar (Masuk Arus Kas Keluar)');
            $sheet->setCellValue("H{$row}", "=SUMIF(I6:I{$lastDataRow},\"Sudah Dibayar\",H6:H{$lastDataRow})");
            $sheet->mergeCells("I{$row}:K{$row}");
            $sheet->getRowDimension($row)->setRowHeight(21);
            $sheet->getStyle("A{$row}:K{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_INCOME_FILL);
            $sheet->getStyle("A{$row}:H{$row}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_INCOME_TEXT);
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
            $this->applyThinRowBorders($sheet, "A{$row}:K{$row}");
            $row++;

            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Belum Dibayar (Kewajiban Tertunda)');
            $sheet->setCellValue("H{$row}", "=SUMIF(I6:I{$lastDataRow},\"Belum Dibayar\",H6:H{$lastDataRow})");
            $sheet->mergeCells("I{$row}:K{$row}");
            $sheet->getRowDimension($row)->setRowHeight(21);
            $sheet->getStyle("A{$row}:K{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_WARN_FILL);
            $sheet->getStyle("A{$row}:H{$row}")->getFont()->setBold(true)->getColor()->setARGB('FF' . self::COLOR_WARN_TEXT);
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode(self::FMT_RUPIAH);
            $this->applyThinRowBorders($sheet, "A{$row}:K{$row}");

            $sheet->setAutoFilter("A{$headerRow}:K{$lastDataRow}");
        }

        $widths = [
            'A' => 6,
            'B' => 14,
            'C' => 25,
            'D' => 24,
            'E' => 14,
            'F' => 12,
            'G' => 19,
            'H' => 19,
            'I' => 17,
            'J' => 15,
            'K' => 28,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $this->configureSheetView($sheet, 'A6', true);

        return $lastDataRow;
    }

    private function applyBanner(
        Worksheet $sheet,
        string $lastCol,
        string $companyName,
        string $reportTitle,
        string $metaLine
    ): void {
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->mergeCells("A3:{$lastCol}3");

        $sheet->setCellValue('A1', $companyName);
        $sheet->setCellValue('A2', $reportTitle);
        $sheet->setCellValue('A3', $metaLine);

        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getRowDimension(2)->setRowHeight(21);
        $sheet->getRowDimension(3)->setRowHeight(19);
        $sheet->getRowDimension(4)->setRowHeight(10);

        $sheet->getStyle("A1:{$lastCol}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_BRAND);
        $sheet->getStyle("A1:{$lastCol}3")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setARGB('FFD3ECE8');
        $sheet->getStyle('A3')->getFont()->setSize(9)->setItalic(true)->getColor()->setARGB('FFA8DAD3');
    }

    private function applySectionHeader(Worksheet $sheet, int $row, string $startCol, string $endCol, string $title): void
    {
        $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
        $sheet->setCellValue("{$startCol}{$row}", $title);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle("{$startCol}{$row}:{$endCol}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_BRAND_SOFT);
        $sheet->getStyle("{$startCol}{$row}")->getFont()->setBold(true)->setSize(10.5)->getColor()->setARGB('FF' . self::COLOR_BRAND_DARK);
        $sheet->getStyle("{$startCol}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
        $sheet->getStyle("{$startCol}{$row}:{$endCol}{$row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF' . self::COLOR_BRAND);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function applyTableHeader(Worksheet $sheet, int $row, array $headers, ?string $extendToCol = null): void
    {
        $cols = array_keys($headers);
        $firstCol = $cols[0];
        $lastCol = $extendToCol ?? $cols[count($cols) - 1];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$row}", $label);
        }

        $sheet->getRowDimension($row)->setRowHeight(24);
        $range = "{$firstCol}{$row}:{$lastCol}{$row}";
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_BRAND);
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(10)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }

    private function applyTotalRowStyle(Worksheet $sheet, int $row, string $startCol, string $endCol): void
    {
        $range = "{$startCol}{$row}:{$endCol}{$row}";
        $sheet->getRowDimension($row)->setRowHeight(25);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_BRAND_SOFT);
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(10.5)->getColor()->setARGB('FF' . self::COLOR_BRAND_DARK);
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($range)->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF' . self::COLOR_BRAND);
        $sheet->getStyle($range)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE)->getColor()->setARGB('FF' . self::COLOR_BRAND);
        $sheet->getStyle($range)->getBorders()->getLeft()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF' . self::COLOR_BORDER);
        $sheet->getStyle($range)->getBorders()->getRight()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF' . self::COLOR_BORDER);
    }

    private function applyThinRowBorders(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($range)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FF' . self::COLOR_BORDER);
    }

    /**
     * Write user-supplied text explicitly as a safe string literal (prevents formula crashes & CSV/Excel injection).
     */
    private function setSafeText(Worksheet $sheet, string $cell, string $value): void
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;
        $sheet->setCellValueExplicit($cell, $clean, DataType::TYPE_STRING);
    }

    private function configureSheetView(Worksheet $sheet, string $freezeCell, bool $landscape): void
    {
        $sheet->freezePane($freezeCell);
        $sheet->setShowGridlines(true);

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation($landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
    }
}
