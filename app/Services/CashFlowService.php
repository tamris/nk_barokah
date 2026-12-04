<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCrewWage;
use App\Models\CashFlowEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CashFlowService
{
    /**
     * Resolve period preset or custom date bounds.
     *
     * @return array{period: string, start: ?Carbon, end: ?Carbon, label_id: string, label_en: string}
     */
    public function resolvePeriod(?string $period = 'all', ?string $startDate = null, ?string $endDate = null): array
    {
        $period = in_array($period, ['all', 'this_month', 'last_month', 'this_year', 'custom'], true)
            ? $period
            : 'all';

        $now = Carbon::now();

        if ($period === 'this_month') {
            $start = $now->copy()->startOfMonth();
            $end = $now->copy()->endOfMonth();

            return [
                'period'   => 'this_month',
                'start'    => $start,
                'end'      => $end,
                'label_id' => 'Bulan Ini (' . $start->copy()->locale('id')->isoFormat('MMMM Y') . ')',
                'label_en' => 'This Month (' . $start->format('F Y') . ')',
            ];
        }

        if ($period === 'last_month') {
            $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'period'   => 'last_month',
                'start'    => $start,
                'end'      => $end,
                'label_id' => 'Bulan Lalu (' . $start->copy()->locale('id')->isoFormat('MMMM Y') . ')',
                'label_en' => 'Last Month (' . $start->format('F Y') . ')',
            ];
        }

        if ($period === 'this_year') {
            $start = $now->copy()->startOfYear();
            $end = $now->copy()->endOfYear();

            return [
                'period'   => 'this_year',
                'start'    => $start,
                'end'      => $end,
                'label_id' => 'Tahun ' . $now->year,
                'label_en' => 'Year ' . $now->year,
            ];
        }

        if ($period === 'custom' && ($startDate || $endDate)) {
            $start = $startDate ? Carbon::parse($startDate)->startOfDay() : null;
            $end = $endDate ? Carbon::parse($endDate)->endOfDay() : null;

            if ($start && $end && $start->greaterThan($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            $fromId = $start ? $start->copy()->locale('id')->isoFormat('D MMM Y') : 'Awal';
            $toId = $end ? $end->copy()->locale('id')->isoFormat('D MMM Y') : 'Sekarang';
            $fromEn = $start ? $start->format('M d, Y') : 'Start';
            $toEn = $end ? $end->format('M d, Y') : 'Present';

            return [
                'period'   => 'custom',
                'start'    => $start,
                'end'      => $end,
                'label_id' => "{$fromId} – {$toId}",
                'label_en' => "{$fromEn} – {$toEn}",
            ];
        }

        return [
            'period'   => 'all',
            'start'    => null,
            'end'      => null,
            'label_id' => 'Semua Periode',
            'label_en' => 'All Time',
        ];
    }

    /**
     * Build the full unified financial & cash flow dataset for UI or Excel export.
     */
    public function buildReport(
        ?string $period = 'all',
        ?string $startDate = null,
        ?string $endDate = null,
        ?Collection $preloadedBookings = null
    ): array {
        $range = $this->resolvePeriod($period, $startDate, $endDate);
        $start = $range['start'];
        $end = $range['end'];

        $hasCrewWagesTable = Schema::hasTable('booking_crew_wages');
        $hasCashFlowTable = Schema::hasTable('cash_flow_entries');

        if ($preloadedBookings !== null) {
            $allBookings = $preloadedBookings;
        } else {
            $relations = ['package', 'addons'];
            if ($hasCrewWagesTable) {
                $relations[] = 'crewWages';
            }
            $allBookings = Booking::with($relations)->orderByDesc('event_date')->get();
        }

        $manualEntries = $hasCashFlowTable
            ? CashFlowEntry::with('booking')->orderByDesc('transaction_date')->orderByDesc('id')->get()
            : collect();

        $inRange = function (?Carbon $dt) use ($start, $end): bool {
            if (!$dt) {
                return false;
            }
            if ($start && $dt->lt($start)) {
                return false;
            }
            if ($end && $dt->gt($end)) {
                return false;
            }
            return true;
        };

        $rawTransactions = collect();
        $invoices = collect();
        $crewWages = collect();

        $clientIn = 0.0;
        $manualIn = 0.0;
        $wagesOut = 0.0;
        $manualOut = 0.0;

        $totalBilled = 0.0;
        $totalOutstanding = 0.0;
        $unpaidWages = 0.0;
        $unpaidWagesCount = 0;

        // 1. Automatic Booking Payments + Invoices + Crew Wages
        foreach ($allBookings as $b) {
            $eventDate = Carbon::parse($b->event_date);
            $paymentDate = $b->updated_at ? Carbon::parse($b->updated_at) : ($b->created_at ? Carbon::parse($b->created_at) : $eventDate);
            $createdDate = $b->created_at ? Carbon::parse($b->created_at) : $eventDate;
            // Use booking creation/confirmation date for cash collection chronology
            $cashInDate = $b->status === 'completed' ? $paymentDate : $createdDate;

            // Invoices sheet (filtered by event_date if period is set)
            if ($inRange($eventDate) || ($start === null && $end === null)) {
                $isActive = $b->status !== 'rejected';
                if ($isActive) {
                    $totalBilled += (float) $b->grand_total;
                    if (in_array($b->status, ['pending_verification', 'confirmed', 'completed'], true) && (float) $b->remaining_balance > 0) {
                        $totalOutstanding += (float) $b->remaining_balance;
                    }
                }

                $invoices->push([
                    'id'                => $b->id,
                    'invoice_number'    => $b->invoice_number,
                    'event_date'        => $eventDate->format('Y-m-d'),
                    'event_date_label'  => $eventDate->copy()->locale('id')->isoFormat('D MMM Y'),
                    'customer_name'     => $b->customer_name,
                    'service_name'      => $b->event_type === 'sewa_alat' ? 'Sewa Alat Lepas' : ($b->package_name ?: '-'),
                    'grand_total'       => (float) $b->grand_total,
                    'amount_paid'       => (float) $b->amount_paid,
                    'remaining_balance' => $isActive ? max(0.0, (float) $b->remaining_balance) : 0.0,
                    'status'            => $b->status,
                    'dp_forfeited'      => (bool) $b->dp_forfeited,
                    'invoice_status'    => $b->status === 'rejected'
                        ? ($b->dp_forfeited ? 'Dibatalkan (DP Hangus)' : 'Dibatalkan')
                        : ((float) $b->remaining_balance <= 0
                            ? 'Lunas'
                            : ($b->status === 'pending_verification'
                                ? 'Menunggu Verifikasi'
                                : (($b->status === 'completed' || $eventDate->copy()->startOfDay()->lt(Carbon::today())) ? 'Jatuh Tempo' : 'Belum Lunas'))),
                ]);
            }

            // Automatic Cash In from confirmed/completed bookings (or forfeited DP)
            $isCollectible = in_array($b->status, ['confirmed', 'completed'], true)
                || ($b->status === 'rejected' && (bool) $b->dp_forfeited);

            if ($isCollectible && (float) $b->amount_paid > 0 && $inRange($cashInDate)) {
                $amount = (float) $b->amount_paid;
                $clientIn += $amount;

                $isForfeited = $b->status === 'rejected' && (bool) $b->dp_forfeited;
                $isFullPaid = !$isForfeited && (float) $b->remaining_balance <= 0;

                $rawTransactions->push([
                    'uid'               => 'booking-' . $b->id,
                    'id'                => $b->id,
                    'date'              => $cashInDate->format('Y-m-d'),
                    'sort_key'          => $cashInDate->format('Y-m-d') . '-1-' . str_pad((string) $b->id, 8, '0', STR_PAD_LEFT),
                    'type'              => CashFlowEntry::TYPE_INCOME,
                    'source'            => 'booking',
                    'reference'         => '#' . $b->invoice_number,
                    'category'          => $isForfeited ? 'DP Hangus (Batal)' : ($isFullPaid ? 'Pelunasan Klien' : 'Pembayaran DP Klien'),
                    'description'       => $b->customer_name . ' — ' . ($b->event_type === 'sewa_alat' ? 'Sewa Alat Lepas' : ($b->package_name ?: 'Tenda')),
                    'notes'             => $b->venue_address ? str()->limit($b->venue_address, 80) : '',
                    'amount'            => $amount,
                    'payment_method'    => 'transfer',
                    'booking_id'        => $b->id,
                    'deletable'         => false,
                    'delete_url'        => null,
                ]);
            }

            // Crew Wages
            if ($hasCrewWagesTable && $b->status !== 'rejected' && $b->relationLoaded('crewWages')) {
                foreach ($b->crewWages as $w) {
                    /** @var BookingCrewWage $w */
                    $wageDate = $w->is_paid
                        ? ($w->paid_at ? Carbon::parse($w->paid_at) : ($w->updated_at ? Carbon::parse($w->updated_at) : $eventDate))
                        : ($w->created_at ? Carbon::parse($w->created_at) : $eventDate);

                    $fmtNum = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
                    $dimLabel = ($w->length_m && $w->width_m)
                        ? $fmtNum($w->length_m) . ' × ' . $fmtNum($w->width_m) . ' m'
                        : '-';

                    if ($inRange($wageDate) || ($start === null && $end === null)) {
                        $crewWages->push([
                            'id'               => $w->id,
                            'booking_id'       => $b->id,
                            'invoice_number'   => $b->invoice_number,
                            'customer_name'    => $b->customer_name,
                            'wage_type_name'   => $w->wage_type_name,
                            'dimension_label'  => $dimLabel,
                            'meters'           => (float) $w->meters,
                            'unit'             => $w->unit ?: 'm²',
                            'rate_per_meter'   => (float) $w->rate_per_meter,
                            'subtotal'         => (float) $w->subtotal,
                            'is_paid'          => (bool) $w->is_paid,
                            'paid_at_label'    => $w->paid_at ? Carbon::parse($w->paid_at)->copy()->locale('id')->isoFormat('D MMM Y') : '-',
                            'notes'            => $w->notes ?: '',
                        ]);

                        if (!$w->is_paid) {
                            $unpaidWages += (float) $w->subtotal;
                            $unpaidWagesCount++;
                        }
                    }

                    // Automatic Cash Out ONLY when crew wage is actually PAID
                    if ($w->is_paid && (float) $w->subtotal > 0 && $inRange($wageDate)) {
                        $sub = (float) $w->subtotal;
                        $wagesOut += $sub;

                        $rawTransactions->push([
                            'uid'            => 'wage-' . $w->id,
                            'id'             => $w->id,
                            'date'           => $wageDate->format('Y-m-d'),
                            'sort_key'       => $wageDate->format('Y-m-d') . '-2-' . str_pad((string) $w->id, 8, '0', STR_PAD_LEFT),
                            'type'           => CashFlowEntry::TYPE_EXPENSE,
                            'source'         => 'crew_wage',
                            'reference'      => '#' . $b->invoice_number,
                            'category'       => 'Upah Kru Borongan',
                            'description'    => $w->wage_type_name . ' (' . $fmtNum($w->meters) . ' ' . ($w->unit ?: 'm²') . ') — ' . $b->customer_name,
                            'notes'          => $w->notes ?: '',
                            'amount'         => $sub,
                            'payment_method' => 'cash',
                            'booking_id'     => $b->id,
                            'deletable'      => false,
                            'delete_url'     => null,
                        ]);
                    }
                }
            }
        }

        // 2. Manual Cash Flow Entries (Operational Expenses & Extra Income)
        foreach ($manualEntries as $entry) {
            /** @var CashFlowEntry $entry */
            $txDate = Carbon::parse($entry->transaction_date);
            if (!$inRange($txDate)) {
                continue;
            }

            $amount = (float) $entry->amount;
            if ($entry->type === CashFlowEntry::TYPE_INCOME) {
                $manualIn += $amount;
            } else {
                $manualOut += $amount;
            }

            $linkedCode = $entry->booking?->invoice_number;

            $rawTransactions->push([
                'uid'            => 'manual-' . $entry->id,
                'id'             => $entry->id,
                'date'           => $txDate->format('Y-m-d'),
                'sort_key'       => $txDate->format('Y-m-d') . '-3-' . str_pad((string) $entry->id, 8, '0', STR_PAD_LEFT),
                'type'           => $entry->type,
                'source'         => 'manual',
                'reference'      => $linkedCode ? '#' . $linkedCode : ($entry->reference_code ?: 'MANUAL-' . str_pad((string) $entry->id, 3, '0', STR_PAD_LEFT)),
                'category'       => $entry->category,
                'description'    => $entry->description,
                'notes'          => $entry->notes ?: '',
                'amount'         => $amount,
                'payment_method' => $entry->payment_method ?: 'transfer',
                'booking_id'     => $entry->booking_id,
                'deletable'      => true,
                'delete_url'     => route('admin.cash_flow.delete', ['id' => $entry->id]),
            ]);
        }

        // 3. Sort Chronologically (ASC) to calculate exact Running Balance
        $runningBalance = 0.0;
        $chronological = $rawTransactions
            ->sortBy('sort_key')
            ->values()
            ->map(function (array $tx) use (&$runningBalance) {
                $cashIn = $tx['type'] === CashFlowEntry::TYPE_INCOME ? $tx['amount'] : 0.0;
                $cashOut = $tx['type'] === CashFlowEntry::TYPE_EXPENSE ? $tx['amount'] : 0.0;
                $runningBalance += ($cashIn - $cashOut);

                $txDate = Carbon::parse($tx['date']);

                return array_merge($tx, [
                    'date_short_id'      => $txDate->copy()->locale('id')->isoFormat('D MMM Y'),
                    'date_short_en'      => $txDate->format('M d, Y'),
                    'month_key'          => $txDate->format('Y-m'),
                    'cash_in'            => $cashIn,
                    'cash_out'           => $cashOut,
                    'running_balance'    => $runningBalance,
                    'amount_formatted'   => 'Rp ' . number_format($tx['amount'], 0, ',', '.'),
                    'balance_formatted'  => ($runningBalance < 0 ? '-Rp ' : 'Rp ') . number_format(abs($runningBalance), 0, ',', '.'),
                ]);
            });

        $totalIn = $clientIn + $manualIn;
        $totalOut = $wagesOut + $manualOut;
        $netCashFlow = $totalIn - $totalOut;
        $profitMargin = $totalIn > 0 ? round(($netCashFlow / $totalIn) * 100, 1) : 0.0;

        // 4. Category Breakdowns
        $buildCategories = function (string $type, float $grandTotal) use ($chronological): array {
            return $chronological
                ->where('type', $type)
                ->groupBy('category')
                ->map(function (Collection $group, string $cat) use ($grandTotal) {
                    $sum = (float) $group->sum('amount');
                    return [
                        'category'         => $cat,
                        'count'            => $group->count(),
                        'total'            => $sum,
                        'total_formatted'  => 'Rp ' . number_format($sum, 0, ',', '.'),
                        'percent'          => $grandTotal > 0 ? round(($sum / $grandTotal) * 100, 1) : 0.0,
                    ];
                })
                ->sortByDesc('total')
                ->values()
                ->all();
        };

        // 5. Monthly Breakdown (ASC for Excel / chart trend)
        $monthly = $chronological
            ->groupBy('month_key')
            ->sortKeys()
            ->map(function (Collection $group, string $monthKey) {
                $in = (float) $group->sum('cash_in');
                $out = (float) $group->sum('cash_out');
                $net = $in - $out;
                $dt = Carbon::createFromFormat('Y-m', $monthKey)->startOfMonth();

                return [
                    'month_key'     => $monthKey,
                    'label_id'      => $dt->copy()->locale('id')->isoFormat('MMMM Y'),
                    'label_en'      => $dt->format('F Y'),
                    'cash_in'       => $in,
                    'cash_out'      => $out,
                    'net'           => $net,
                    'margin'        => $in > 0 ? round(($net / $in) * 100, 1) : 0.0,
                    'tx_count'      => $group->count(),
                ];
            })
            ->values()
            ->all();

        $fmtRp = fn (float $val) => ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');

        return [
            'period'          => $range,
            'transactions'    => $chronological->values()->all(),              // ASC (ideal for Excel ledger)
            'transactions_ui' => $chronological->reverse()->values()->all(),   // DESC (newest first for UI)
            'invoices'        => $invoices->sortByDesc('event_date')->values()->all(),
            'crew_wages'      => $crewWages->values()->all(),
            'categories_in'   => $buildCategories(CashFlowEntry::TYPE_INCOME, $totalIn),
            'categories_out'  => $buildCategories(CashFlowEntry::TYPE_EXPENSE, $totalOut),
            'monthly'         => $monthly,
            'summary'         => [
                'total_in'            => $totalIn,
                'total_in_fmt'        => $fmtRp($totalIn),
                'client_in'           => $clientIn,
                'client_in_fmt'       => $fmtRp($clientIn),
                'manual_in'           => $manualIn,
                'manual_in_fmt'       => $fmtRp($manualIn),
                'total_out'           => $totalOut,
                'total_out_fmt'       => $fmtRp($totalOut),
                'wages_out'           => $wagesOut,
                'wages_out_fmt'       => $fmtRp($wagesOut),
                'manual_out'          => $manualOut,
                'manual_out_fmt'      => $fmtRp($manualOut),
                'net_cash_flow'       => $netCashFlow,
                'net_cash_flow_fmt'   => $fmtRp($netCashFlow),
                'profit_margin'       => $profitMargin,
                'total_billed'        => $totalBilled,
                'total_billed_fmt'    => $fmtRp($totalBilled),
                'total_outstanding'   => $totalOutstanding,
                'total_outstanding_fmt' => $fmtRp($totalOutstanding),
                'unpaid_wages'        => $unpaidWages,
                'unpaid_wages_fmt'    => $fmtRp($unpaidWages),
                'unpaid_wages_count'  => $unpaidWagesCount,
                'tx_count'            => $chronological->count(),
            ],
        ];
    }
}
