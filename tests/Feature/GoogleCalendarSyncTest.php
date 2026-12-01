<?php

namespace Tests\Feature;

use App\Jobs\SyncBookingToGoogleServicesJob;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GoogleCalendarSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pending_and_rejected_bookings_produce_null_calendar_payloads(): void
    {
        $package = Package::where('base_price', '>', 0)->first();

        foreach (['pending_verification', 'rejected'] as $idx => $status) {
            $booking = Booking::create([
                'invoice_number'     => "NKB/12/SKIP{$idx}",
                'customer_name'      => 'BELUM CONFIRM',
                'customer_phone'     => '081234567890',
                'event_date'         => '2026-12-16',
                'event_end_date'     => '2026-12-18',
                'duration_days'      => 3,
                'package_id'         => $package->id,
                'package_name'       => $package->name,
                'package_price'      => $package->base_price,
                'addon_total_price'  => 0,
                'grand_total'        => $package->base_price,
                'amount_paid'        => 1000000,
                'remaining_balance'  => $package->base_price - 1000000,
                'payment_type'       => 'dp',
                'payment_proof_path' => '',
                'status'             => $status,
                'survey_requested'   => true,
                'survey_date'        => '2026-12-05',
                'survey_time_slot'   => 'morning',
            ]);

            $payloads = (new SyncBookingToGoogleServicesJob($booking))->buildCalendarEventsPayload();

            $this->assertNull($payloads['google_calendar_event_id']);
            $this->assertNull($payloads['google_calendar_setup_event_id']);
            $this->assertNull($payloads['google_calendar_teardown_event_id']);
            $this->assertNull($payloads['google_calendar_survey_event_id']);
        }
    }

    public function test_confirmed_booking_builds_all_four_color_coded_calendar_events(): void
    {
        $package = Package::where('slug', 'paket-2')->first() ?? Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/12/SYNC01',
            'customer_name'      => 'REZA & DIAN',
            'customer_phone'     => '085183125526',
            'event_type'         => 'pernikahan',
            'event_date'         => '2026-12-16',
            'event_end_date'     => '2026-12-18',
            'duration_days'      => 3,
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 7000000,
            'addon_total_price'  => 0,
            'grand_total'        => 7000000,
            'amount_paid'        => 1000000,
            'remaining_balance'  => 6000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
            'venue_address'      => 'Jl. Raya Banjaran Selatan RT 03 RW 01',
            'tent_color_theme'   => 'Putih + Cream',
            'operational_notes'  => 'Masuk lewat gang barat',
            'survey_requested'   => true,
            'survey_date'        => '2026-12-05',
            'survey_time_slot'   => 'morning',
            'survey_status'      => 'scheduled',
        ]);

        $payloads = (new SyncBookingToGoogleServicesJob($booking))->buildCalendarEventsPayload();

        // 1. Hari H Acara (Hijau = 10)
        $this->assertEquals("[CONFIRMED] [DP] Pernikahan: REZA & DIAN", $payloads['google_calendar_event_id']['summary']);
        $this->assertEquals('2026-12-16', $payloads['google_calendar_event_id']['start']);
        $this->assertEquals('2026-12-19', $payloads['google_calendar_event_id']['end']);
        $this->assertEquals('10', $payloads['google_calendar_event_id']['color_id']);

        // 2. Pasang H-2 (Biru = 7, tanpa harga)
        $this->assertEquals("[PASANG] REZA & DIAN — {$package->name}", $payloads['google_calendar_setup_event_id']['summary']);
        $this->assertEquals('2026-12-14', $payloads['google_calendar_setup_event_id']['start']);
        $this->assertEquals('2026-12-15', $payloads['google_calendar_setup_event_id']['end']);
        $this->assertEquals('7', $payloads['google_calendar_setup_event_id']['color_id']);
        $this->assertStringContainsString('Putih + Cream', $payloads['google_calendar_setup_event_id']['description']);
        $this->assertStringContainsString('Masuk lewat gang barat', $payloads['google_calendar_setup_event_id']['description']);
        $this->assertStringNotContainsString('Rp ', $payloads['google_calendar_setup_event_id']['description']);

        // 3. Bongkar H+1 (Oranye = 6, ada info batas pelunasan H+1)
        $this->assertEquals("[BONGKAR] REZA & DIAN — {$package->name}", $payloads['google_calendar_teardown_event_id']['summary']);
        $this->assertEquals('2026-12-19', $payloads['google_calendar_teardown_event_id']['start']);
        $this->assertEquals('2026-12-20', $payloads['google_calendar_teardown_event_id']['end']);
        $this->assertEquals('6', $payloads['google_calendar_teardown_event_id']['color_id']);
        $this->assertStringContainsString('Batas Pelunasan H+1', $payloads['google_calendar_teardown_event_id']['description']);

        // 4. Survei Lokasi (Ungu = 3)
        $this->assertEquals('[SURVEI] REZA & DIAN (Pagi 09:00-12:00)', $payloads['google_calendar_survey_event_id']['summary']);
        $this->assertEquals('2026-12-05', $payloads['google_calendar_survey_event_id']['start']);
        $this->assertEquals('2026-12-06', $payloads['google_calendar_survey_event_id']['end']);
        $this->assertEquals('3', $payloads['google_calendar_survey_event_id']['color_id']);
    }

    public function test_sewa_alat_uses_antar_ambil_labels_and_omits_survey_when_not_requested(): void
    {
        $customPackage = Package::where('slug', 'custom-alat-saja')->first() ?? Package::first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/12/ALAT01',
            'customer_name'      => 'PT BAROKAH LOGISTIK',
            'customer_phone'     => '081377771111',
            'event_type'         => 'sewa_alat',
            'event_date'         => '2026-12-22',
            'event_end_date'     => '2026-12-22',
            'duration_days'      => 1,
            'package_id'         => $customPackage->id,
            'package_name'       => 'Custom',
            'package_price'      => 0,
            'addon_total_price'  => 1500000,
            'grand_total'        => 1500000,
            'amount_paid'        => 1500000,
            'remaining_balance'  => 0,
            'payment_type'       => 'lunas',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
            'survey_requested'   => false,
        ]);

        $payloads = (new SyncBookingToGoogleServicesJob($booking))->buildCalendarEventsPayload();

        $this->assertStringStartsWith('[ANTAR ALAT]', $payloads['google_calendar_setup_event_id']['summary']);
        $this->assertStringStartsWith('[AMBIL ALAT]', $payloads['google_calendar_teardown_event_id']['summary']);
        $this->assertNull($payloads['google_calendar_survey_event_id']);
    }

    public function test_operations_and_survey_updates_dispatch_google_sync_only_when_confirmed(): void
    {
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $pending = Booking::create([
            'invoice_number'     => 'NKB/12/PEND01',
            'customer_name'      => 'MASIH PENDING',
            'customer_phone'     => '081234567890',
            'event_date'         => '2026-12-25',
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 1000000,
            'remaining_balance'  => 4000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'pending_verification',
        ]);

        $this->actingAs($owner)->post(route('admin.bookings.operations', $pending->id), [
            'setup_date' => '2026-12-23',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('admin.bookings.survey_status', $pending->id), [
            'survey_status' => 'completed',
        ])->assertRedirect();

        Queue::assertNothingPushed();

        // Now confirm directly in DB and update operations + survey -> both dispatch sync
        $pending->update(['status' => 'confirmed']);

        $this->actingAs($owner)->post(route('admin.bookings.operations', $pending->id), [
            'setup_date' => '2026-12-22',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('admin.bookings.survey_status', $pending->id), [
            'survey_status' => 'completed',
        ])->assertRedirect();

        Queue::assertPushed(SyncBookingToGoogleServicesJob::class, 2);
    }
}
