<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingCrewWage;
use App\Models\CashFlowEntry;
use App\Models\Package;
use App\Models\User;
use App\Services\CashFlowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CashFlowAndExcelTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::create([
            'name'     => 'Owner NK Barokah',
            'email'    => 'owner@nkbarokah.test',
            'password' => bcrypt('password'),
            'role'     => User::ROLE_OWNER,
            'pin'      => '123456',
        ]);
    }

    private function createStaff(): User
    {
        return User::create([
            'name'     => 'Koordinator Lapangan',
            'email'    => 'staff@nkbarokah.test',
            'password' => bcrypt('password'),
            'role'     => User::ROLE_STAFF,
            'pin'      => '654321',
        ]);
    }

    private function createSampleBooking(array $overrides = []): Booking
    {
        $package = Package::first() ?: Package::create([
            'name'        => 'Paket 1',
            'slug'        => 'paket-1',
            'base_price'  => 10000000,
            'description' => 'Tenda VIP 6x10m',
            'is_active'   => true,
        ]);

        return Booking::create(array_merge([
            'invoice_number'        => 'NKB/12/01',
            'event_type'            => 'pernikahan',
            'customer_name'         => 'BUDI & SITI',
            'customer_phone'        => '081234567890',
            'customer_email'        => 'budi@example.com',
            'event_date'            => '2026-12-10',
            'event_end_date'        => '2026-12-11',
            'duration_days'         => 2,
            'package_id'            => $package->id,
            'package_name'          => $package->name,
            'package_price'         => 10000000,
            'additional_day_charge' => 0,
            'addon_total_price'     => 0,
            'discount_amount'       => 0,
            'owner_discount'        => 0,
            'transport_fee'         => 0,
            'grand_total'           => 10000000,
            'payment_type'          => 'dp',
            'amount_paid'           => 4000000,
            'remaining_balance'     => 6000000,
            'status'                => 'confirmed',
            'payment_proof_path'    => '',
            'venue_address'         => 'Jl. Slawi Kulon No. 10',
        ], $overrides));
    }

    public function test_owner_can_record_and_delete_manual_cash_flow_and_ledger_calculates_accurately(): void
    {
        $owner = $this->createOwner();
        $booking = $this->createSampleBooking([
            'amount_paid'       => 5000000,
            'remaining_balance' => 5000000,
            'status'            => 'confirmed',
        ]);

        // Paid crew wage (should appear in Cash Out)
        BookingCrewWage::create([
            'booking_id'     => $booking->id,
            'wage_type_name' => 'Tenda VIP',
            'unit'           => 'm²',
            'length_m'       => 6,
            'width_m'        => 10,
            'meters'         => 60,
            'rate_per_meter' => 15000,
            'subtotal'       => 900000,
            'is_paid'        => true,
            'paid_at'        => now(),
        ]);

        // Unpaid crew wage (must NOT appear in Cash Out yet)
        BookingCrewWage::create([
            'booking_id'     => $booking->id,
            'wage_type_name' => 'Panggung',
            'unit'           => 'm²',
            'meters'         => 20,
            'rate_per_meter' => 10000,
            'subtotal'       => 200000,
            'is_paid'        => false,
        ]);

        // Owner records manual expense (BBM)
        $response = $this->actingAs($owner)->post(route('admin.cash_flow.store'), [
            'transaction_date' => now()->format('Y-m-d'),
            'type'             => 'expense',
            'category'         => 'BBM & Transportasi',
            'description'      => 'Solar truk pengiriman tenda',
            'amount'           => '350.000',
            'payment_method'   => 'cash',
            'booking_id'       => $booking->id,
            'notes'            => 'Nota SPBU Slawi',
        ]);

        $response->assertRedirect(route('admin.bookings.index', ['tab' => 'cash_flow']));

        $entry = CashFlowEntry::firstOrFail();
        $this->assertEquals(350000, (int) $entry->amount);
        $this->assertSame('expense', $entry->type);
        $this->assertSame($booking->id, $entry->booking_id);

        // Verify CashFlowService aggregates all sources cleanly without double-counting
        $report = app(CashFlowService::class)->buildReport('all');
        $this->assertEquals(5000000, $report['summary']['total_in']);
        $this->assertEquals(1250000, $report['summary']['total_out']); // 900k paid wage + 350k fuel
        $this->assertEquals(3750000, $report['summary']['net_cash_flow']);
        $this->assertEquals(200000, $report['summary']['unpaid_wages']);
        $this->assertEquals(5000000, $report['summary']['total_outstanding']);

        // Owner can delete manual entry
        $this->actingAs($owner)
            ->delete(route('admin.cash_flow.delete', ['id' => $entry->id]))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'cash_flow']));

        $this->assertDatabaseCount('cash_flow_entries', 0);
    }

    public function test_owner_can_download_valid_professional_four_sheet_excel_with_live_formulas(): void
    {
        $owner = $this->createOwner();
        $booking = $this->createSampleBooking([
            'amount_paid'       => 6000000,
            'remaining_balance' => 4000000,
            'status'            => 'confirmed',
        ]);

        BookingCrewWage::create([
            'booking_id'     => $booking->id,
            'wage_type_name' => 'Tenda Dekor',
            'unit'           => 'm²',
            'length_m'       => 8,
            'width_m'        => 10,
            'meters'         => 80,
            'rate_per_meter' => 15000,
            'subtotal'       => 1200000,
            'is_paid'        => true,
            'paid_at'        => now(),
        ]);

        BookingCrewWage::create([
            'booking_id'     => $booking->id,
            'wage_type_name' => 'Bongkar',
            'unit'           => 'm²',
            'meters'         => 30,
            'rate_per_meter' => 10000,
            'subtotal'       => 300000,
            'is_paid'        => false,
        ]);

        CashFlowEntry::create([
            'transaction_date' => now()->format('Y-m-d'),
            'type'             => CashFlowEntry::TYPE_EXPENSE,
            'category'         => 'Konsumsi Kru',
            'description'      => 'Makan siang kru pasang',
            'amount'           => 250000,
            'payment_method'   => 'cash',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.finance.export_excel', ['period' => 'all']));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        // Parse binary XLSX response using PhpSpreadsheet to guarantee zero file corruption & valid live formulas
        $tmpFile = tempnam(sys_get_temp_dir(), 'nk_fin_') . '.xlsx';
        file_put_contents($tmpFile, $response->getContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);

            $this->assertSame(
                ['Ringkasan Keuangan', 'Arus Kas', 'Daftar Invoice', 'Upah Kru'],
                $spreadsheet->getSheetNames()
            );

            $summary = $spreadsheet->getSheetByName('Ringkasan Keuangan');
            $this->assertNotNull($summary);

            // Live Excel formulas on Ringkasan Keuangan KPI rows (rows 7..13)
            $this->assertEquals(6000000, (float) $summary->getCell('C7')->getCalculatedValue()); // Total Cash In
            $this->assertEquals(1450000, (float) $summary->getCell('C8')->getCalculatedValue()); // Total Cash Out (1.2m + 250k)
            $this->assertEquals(4550000, (float) $summary->getCell('C9')->getCalculatedValue()); // Net Cash Flow
            $this->assertEquals(10000000, (float) $summary->getCell('C11')->getCalculatedValue()); // Gross Billed
            $this->assertEquals(4000000, (float) $summary->getCell('C12')->getCalculatedValue()); // Outstanding Receivables
            $this->assertEquals(300000, (float) $summary->getCell('C13')->getCalculatedValue()); // Unpaid Crew Wages

            // Verify Arus Kas sheet has live running balance formula
            $ledger = $spreadsheet->getSheetByName('Arus Kas');
            $this->assertStringStartsWith('=', (string) $ledger->getCell('I6')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_field_staff_is_forbidden_from_cash_flow_and_excel_export(): void
    {
        $staff = $this->createStaff();
        $entry = CashFlowEntry::create([
            'transaction_date' => now()->format('Y-m-d'),
            'type'             => CashFlowEntry::TYPE_EXPENSE,
            'category'         => 'Operasional Gudang',
            'description'      => 'Listrik gudang',
            'amount'           => 500000,
            'payment_method'   => 'transfer',
        ]);

        $this->actingAs($staff)->post(route('admin.cash_flow.store'), [
            'transaction_date' => now()->format('Y-m-d'),
            'type'             => 'expense',
            'category'         => 'BBM',
            'description'      => 'Solar',
            'amount'           => 100000,
        ])->assertForbidden();

        $this->actingAs($staff)->delete(route('admin.cash_flow.delete', ['id' => $entry->id]))
            ->assertForbidden();

        $this->actingAs($staff)->get(route('admin.finance.export_excel'))
            ->assertForbidden();

        $this->actingAs($staff)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertDontSee('Download Excel (.xlsx)');
    }

    public function test_excel_export_succeeds_cleanly_when_database_is_completely_empty(): void
    {
        $owner = $this->createOwner();

        $response = $this->actingAs($owner)->get(route('admin.finance.export_excel', ['period' => 'custom']));
        $response->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'nk_empty_') . '.xlsx';
        file_put_contents($tmpFile, $response->getContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $summary = $spreadsheet->getSheetByName('Ringkasan Keuangan');
            $this->assertNotNull($summary);
            $this->assertEquals(0, (float) $summary->getCell('C7')->getCalculatedValue());
            $this->assertEquals(0, (float) $summary->getCell('C8')->getCalculatedValue());
            $this->assertEquals(0, (float) $summary->getCell('C9')->getCalculatedValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_excel_export_safely_handles_formula_characters_in_user_text(): void
    {
        $owner = $this->createOwner();
        $booking = $this->createSampleBooking([
            'customer_name' => '=CMD|A1+B1',
            'amount_paid'   => 2000000,
        ]);

        CashFlowEntry::create([
            'transaction_date' => now()->format('Y-m-d'),
            'type'             => CashFlowEntry::TYPE_EXPENSE,
            'category'         => '+BBM & Solar',
            'description'      => '=20 liter solar truk',
            'amount'           => 200000,
            'payment_method'   => 'cash',
            'booking_id'       => $booking->id,
            'notes'            => '- bon SPBU @Slawi',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.finance.export_excel'));
        $response->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'nk_safe_') . '.xlsx';
        file_put_contents($tmpFile, $response->getContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $ledger = $spreadsheet->getSheetByName('Arus Kas');
            $this->assertNotNull($ledger);
            // Verify user-supplied text starting with "=" is stored as string, NOT executed as formula
            $this->assertSame(\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING, $ledger->getCell('F7')->getDataType());
            $this->assertStringContainsString('=20 liter solar truk', (string) $ledger->getCell('F7')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }
}
