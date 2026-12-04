<?php

namespace Tests\Feature;

use App\Mail\BookingSettledMail;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use App\Services\AdminDashboardService;
use App\Services\AdminNotificationService;
use App\Services\CashFlowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DeferredPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_owner_can_create_tempo_no_dp_vendor_booking_with_zero_cash_in_and_tempo_invoice(): void
    {
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $eventDate = now()->addDays(14)->toDateString();

        $response = $this->actingAs($owner)->post(route('admin.bookings.store'), [
            'event_type'             => 'pernikahan',
            'customer_name'          => 'WO KENCANA VENDOR',
            'customer_phone'         => '0813-9149-7365',
            'job_source'             => 'WO Kencana',
            'event_date'             => $eventDate,
            'event_end_date'         => $eventDate,
            'package_mode'           => 'custom',
            'custom_package_name'    => 'Paket Khusus WO Kencana 8x12',
            'custom_package_price'   => '6.000.000',
            'custom_package_details' => 'Tenda VIP 8x12m, 120 Kursi Futura, Panggung 4x6m',
            'discount_percent'       => 10,
            'payment_type'           => 'tempo',
            'nominal_dp'             => '1.000.000', // Must be ignored when tempo is selected
            'status'                 => 'confirmed',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking = Booking::where('customer_name', 'WO KENCANA VENDOR')->firstOrFail();

        $this->assertEquals('confirmed', $booking->status);
        $this->assertEquals('dp', $booking->payment_type);
        $this->assertEquals(5400000.0, (float) $booking->grand_total);
        $this->assertEquals(0.0, (float) $booking->amount_paid);
        $this->assertEquals(5400000.0, (float) $booking->remaining_balance);

        // Cash Flow must record Rp 0 Cash In and Rp 5.400.000 Outstanding Receivables
        $cashFlow = app(CashFlowService::class)->buildReport('all');
        $this->assertEquals(0.0, (float) $cashFlow['summary']['total_in']);
        $this->assertEquals(5400000.0, (float) $cashFlow['summary']['total_outstanding']);

        // Invoice PDF HTML view must show BELUM BAYAR / TEMPO (not DP TERKONFIRMASI or LUNAS)
        $receiptHtml = view('pdf.receipt', ['booking' => $booking->load(['package', 'addons'])])->render();
        $this->assertStringContainsString('BELUM BAYAR / TEMPO', $receiptHtml);
        $this->assertStringContainsString('TEMPO / TANPA DP', $receiptHtml);
        $this->assertStringNotContainsString('DP TERKONFIRMASI', $receiptHtml);
        $this->assertStringNotContainsString('LUNAS (100% TERBAYAR)', $receiptHtml);
    }

    public function test_completing_unpaid_vendor_booking_keeps_receivable_and_surfaces_in_overdue_notifications(): void
    {
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $pastDate = now()->subDays(5)->toDateString();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/12/TEMPO01',
            'customer_name'      => 'VENDOR NGARET WO',
            'customer_phone'     => '081299998888',
            'customer_email'     => 'vendor@wo.id',
            'event_date'         => $pastDate,
            'event_end_date'     => $pastDate,
            'duration_days'      => 1,
            'package_id'         => $package->id,
            'package_name'       => 'Paket Custom WO',
            'package_price'      => 5000000,
            'is_custom_package'  => true,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 0,
            'remaining_balance'  => 5000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
        ]);

        // Complete the event -> status becomes completed, payment MUST stay unpaid!
        $this->actingAs($owner)
            ->post(route('admin.bookings.complete', $booking->id))
            ->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]))
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals('completed', $booking->status);
        $this->assertEquals(0.0, (float) $booking->amount_paid);
        $this->assertEquals(5000000.0, (float) $booking->remaining_balance);

        // AdminDashboardService must mark invoiceStatus as Overdue and count in outstanding metrics
        $dashboard = app(AdminDashboardService::class)->getDashboardData(true);
        $payloadItem = $dashboard['bookingsPayload']->firstWhere('id', $booking->id);
        $this->assertNotNull($payloadItem);
        $this->assertEquals('Complete', $payloadItem['bookingStatus']);
        $this->assertEquals('Overdue', $payloadItem['invoiceStatus']);
        $this->assertTrue($payloadItem['is_tempo_unpaid']);
        $this->assertEquals(1, $dashboard['metrics']['outstanding_count']);
        $this->assertEquals(0.0, (float) $dashboard['metrics']['revenue']);

        // CashFlowService must keep total_in = 0 and total_outstanding = 5,000,000
        $cashFlow = app(CashFlowService::class)->buildReport('all');
        $this->assertEquals(0.0, (float) $cashFlow['summary']['total_in']);
        $this->assertEquals(5000000.0, (float) $cashFlow['summary']['total_outstanding']);
        $invRow = collect($cashFlow['invoices'])->firstWhere('id', $booking->id);
        $this->assertEquals('Jatuh Tempo', $invRow['invoice_status']);

        // AdminNotificationService must surface overdue receivable at top of action_required with WA collect link
        $notifs = app(AdminNotificationService::class)->getNotifications();
        $overdueNotif = $notifs['action_required']->firstWhere('booking_id', $booking->id);
        $this->assertNotNull($overdueNotif);
        $this->assertEquals('overdue_settlement', $overdueNotif['type']);
        $this->assertEquals('whatsapp', $overdueNotif['action_type']);
        $this->assertStringContainsString('wa.me/6281299998888', $overdueNotif['action_url']);

        // Invoice PDF must render JATUH TEMPO (not LUNAS!)
        $receiptHtml = view('pdf.receipt', ['booking' => $booking->load(['package', 'addons'])])->render();
        $this->assertStringContainsString('JATUH TEMPO', $receiptHtml);
        $this->assertStringNotContainsString('LUNAS (100% TERBAYAR)', $receiptHtml);
    }

    public function test_partial_installment_and_final_settlement_on_completed_booking_update_cash_flow_and_send_mail_once(): void
    {
        Mail::fake();
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();
        $pastDate = now()->subDays(3)->toDateString();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/12/CICIL01',
            'customer_name'      => 'VENDOR CICILAN',
            'customer_phone'     => '081233334444',
            'customer_email'     => 'finance@vendorwo.id',
            'event_date'         => $pastDate,
            'event_end_date'     => $pastDate,
            'duration_days'      => 1,
            'package_id'         => $package->id,
            'package_name'       => 'Paket Custom WO',
            'package_price'      => 5000000,
            'is_custom_package'  => true,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 0,
            'remaining_balance'  => 5000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'completed',
        ]);

        // 1. Vendor pays 1st partial installment: Rp 2.000.000
        $this->actingAs($owner)
            ->post(route('admin.bookings.settle', $booking->id), [
                'payment_amount' => '2.000.000',
            ])
            ->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]))
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals(2000000.0, (float) $booking->amount_paid);
        $this->assertEquals(3000000.0, (float) $booking->remaining_balance);
        $this->assertEquals('dp', $booking->payment_type);
        Mail::assertNothingSent(); // Must NOT send LUNAS mail yet!

        // Cash Flow reflects Rp 2.000.000 Cash In and Rp 3.000.000 Outstanding
        $cashFlowAfterInstallment = app(CashFlowService::class)->buildReport('all');
        $this->assertEquals(2000000.0, (float) $cashFlowAfterInstallment['summary']['total_in']);
        $this->assertEquals(3000000.0, (float) $cashFlowAfterInstallment['summary']['total_outstanding']);

        // 2. Vendor pays remaining Rp 3.000.000 -> LUNAS 100% & sends BookingSettledMail once
        $this->actingAs($owner)
            ->post(route('admin.bookings.settle', $booking->id), [
                'payment_amount' => '3.000.000',
            ])
            ->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]))
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals(5000000.0, (float) $booking->amount_paid);
        $this->assertEquals(0.0, (float) $booking->remaining_balance);
        $this->assertEquals('lunas', $booking->payment_type);

        Mail::assertSent(BookingSettledMail::class, 1);
        Mail::assertSent(BookingSettledMail::class, fn ($m) => $m->hasTo('finance@vendorwo.id'));

        // Cash Flow now shows Rp 5.000.000 Cash In and Rp 0 Outstanding, and overdue alert disappears
        $cashFlowFinal = app(CashFlowService::class)->buildReport('all');
        $this->assertEquals(5000000.0, (float) $cashFlowFinal['summary']['total_in']);
        $this->assertEquals(0.0, (float) $cashFlowFinal['summary']['total_outstanding']);

        $notifsFinal = app(AdminNotificationService::class)->getNotifications();
        $this->assertNull($notifsFinal['action_required']->firstWhere('booking_id', $booking->id));
    }
}
