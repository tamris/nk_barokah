<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Addon;
use App\Models\Booking;
use App\Jobs\SyncBookingToGoogleServicesJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_booking_form_renders_successfully(): void
    {
        $response = $this->get(route('booking.create'));

        $response->assertStatus(200);
        $response->assertSee('Tenda Set');
        $response->assertSee('Kursi');
    }

    public function test_form_uses_https_action_when_behind_cloudflare_proxy(): void
    {
        $response = $this->withHeaders([
            'Host' => 'mytest.trycloudflare.com',
            'X-Forwarded-Proto' => 'https',
        ])->get('https://mytest.trycloudflare.com/booking');

        $response->assertStatus(200);
        $response->assertSee('action="https://mytest.trycloudflare.com/booking"', false);
    }

    public function test_customer_can_create_booking_with_lunas_payment(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $addon = Addon::first();

        $file = UploadedFile::fake()->create('receipt.jpg', 500, 'image/jpeg');

        $eventDate = now()->addYears(2)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'customer_name'  => 'Budi & Ani',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@example.com',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'addons'         => [
                ['id' => $addon->id, 'qty' => 10],
            ],
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);

        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $expectedGrandTotal = $package->base_price + ($addon->unit_price * 10);
        $this->assertEquals($expectedGrandTotal, $booking->grand_total);
        $this->assertEquals($expectedGrandTotal, $booking->amount_paid);
        $this->assertEquals(0, $booking->remaining_balance);
        $this->assertEquals('pending_verification', $booking->status);

        $this->assertCount(1, $booking->addons);
        $this->assertEquals(10, $booking->addons->first()->quantity);

        Queue::assertPushed(SyncBookingToGoogleServicesJob::class);
    }

    public function test_customer_can_create_booking_with_dp_payment(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $eventDate = now()->addYears(2)->format('Y-m-d');
        $dpNominal = 1000000;

        $response = $this->post(route('booking.store'), [
            'customer_name'  => 'Joko & Rina',
            'customer_phone' => '081987654321',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'dp',
            'nominal_dp'     => $dpNominal,
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals($package->base_price, $booking->grand_total);
        $this->assertEquals($dpNominal, $booking->amount_paid);
        $this->assertEquals($package->base_price - $dpNominal, $booking->remaining_balance);
    }

    public function test_anti_overbooking_blocks_booking_when_quota_reached(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $eventDate = now()->addYears(2)->addDays(5)->format('Y-m-d');
        $initialCount = Booking::count();

        // Existing booking on that date
        Booking::create([
            'invoice_number'     => 'INV-EXISTING-01',
            'customer_name'      => 'Klien Lama',
            'customer_phone'     => '081111111111',
            'event_date'         => $eventDate,
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => $package->base_price,
            'addon_total_price'  => 0,
            'grand_total'        => $package->base_price,
            'amount_paid'        => $package->base_price,
            'remaining_balance'  => 0,
            'payment_type'       => 'lunas',
            'payment_proof_path' => 'proofs/dummy.jpg',
            'status'             => 'pending_verification',
        ]);

        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');

        // Second booking attempt on the same date
        $response = $this->from(route('booking.create'))->post(route('booking.store'), [
            'customer_name'  => 'Klien Baru',
            'customer_phone' => '082222222222',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $response->assertSessionHasErrors(['event_date']);
        $this->assertEquals($initialCount + 1, Booking::count());
    }

    public function test_dp_validation_fails_if_dp_exceeds_grand_total_or_below_minimum(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $eventDate = now()->addYears(2)->addMonths(1)->format('Y-m-d');

        // Case 1: Below minimum (min is Rp 1.000.000)
        $responseBelow = $this->post(route('booking.store'), [
            'customer_name'  => 'Test User',
            'customer_phone' => '081234567890',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'dp',
            'nominal_dp'     => 500000, // Rp 500k is below min
            'payment_proof'  => $file,
        ]);
        $responseBelow->assertSessionHasErrors(['nominal_dp']);

        // Case 2: Exceeds grand total
        $responseAbove = $this->post(route('booking.store'), [
            'customer_name'  => 'Test User',
            'customer_phone' => '081234567890',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'dp',
            'nominal_dp'     => $package->base_price + 10000000,
            'payment_proof'  => $file,
        ]);
        $responseAbove->assertSessionHasErrors(['nominal_dp']);
    }

    public function test_customer_can_download_pdf_receipt(): void
    {
        $package = Package::first();
        $booking = Booking::create([
            'invoice_number'     => 'INV-202610-TEST1',
            'customer_name'      => 'Kurniawan & Fitri',
            'customer_phone'     => '081234567890',
            'event_date'         => now()->addMonths(4)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => $package->base_price,
            'addon_total_price'  => 0,
            'grand_total'        => $package->base_price,
            'amount_paid'        => 5000000,
            'remaining_balance'  => $package->base_price - 5000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => 'proofs/test.jpg',
            'status'             => 'pending_verification',
        ]);

        $response = $this->get(route('booking.receipt', $booking->invoice_number));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_customer_can_create_booking_with_two_days_range(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $startDate = '2028-05-15';
        $endDate = '2028-05-16';

        $response = $this->post(route('booking.store'), [
            'customer_name'  => 'Radit & Laura',
            'customer_phone' => '081299887766',
            'event_date'     => $startDate,
            'event_end_date' => $endDate,
            'duration_days'  => 2,
            'package_id'     => $package->id,
            'payment_type'   => 'dp',
            'nominal_dp'     => 1000000,
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals($startDate, $booking->event_date->format('Y-m-d'));
        $this->assertEquals($endDate, $booking->event_end_date->format('Y-m-d'));
        $this->assertEquals(2, $booking->duration_days);
        $this->assertStringContainsString('(2 Hari Acara)', $booking->formatted_event_date);
    }

    public function test_customer_can_create_booking_with_multi_days_range_hotel_style(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $startDate = '2028-06-10';
        $endDate = '2028-06-12'; // 3 days total

        $response = $this->post(route('booking.store'), [
            'customer_name'  => 'Bayu & Citra',
            'customer_phone' => '081299887755',
            'event_date'     => $startDate,
            'event_end_date' => $endDate,
            'duration_days'  => 3,
            'package_id'     => $package->id,
            'payment_type'   => 'dp',
            'nominal_dp'     => 1000000,
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals($startDate, $booking->event_date->format('Y-m-d'));
        $this->assertEquals($endDate, $booking->event_end_date->format('Y-m-d'));
        $this->assertEquals(3, $booking->duration_days);
        $this->assertStringContainsString('(3 Hari Acara)', $booking->formatted_event_date);

        // Standard package covers 2 days. 3rd day incurs 15% charge.
        $expectedCharge = $package->base_price * 0.15;
        $this->assertEquals($expectedCharge, $booking->additional_day_charge);
        $this->assertEquals($package->base_price + $expectedCharge, $booking->grand_total);
    }

    public function test_customer_can_create_booking_with_event_details_and_vendor_info(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $eventDate = now()->addYears(2)->addDays(10)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'customer_name'       => 'Doni & Maya',
            'customer_phone'      => '081234567899',
            'venue_address'       => 'Jl. Mawar No. 12, RT 02 RW 05, Desa Sukamaju',
            'address_landmark'    => 'Dekat Masjid Al-Hidayah, gang sebelah minimarket',
            'parents_name'        => 'Bpk. Hendra & Ibu Eni',
            'instagram_account'   => '@donimaya_wedding',
            'event_time'          => '08:00 - 14:00 WIB',
            'vendor_name'         => 'Rekan Vendor MUA Sarah',
            'vendor_mua'          => 'Sarah MUA Gallery',
            'vendor_decor'        => 'Barokah Floral',
            'vendor_photo_video'  => 'Lensa Cerita',
            'vendor_mc_wo'        => 'MC Rama',
            'event_date'          => $eventDate,
            'package_id'          => $package->id,
            'payment_type'        => 'lunas',
            'payment_proof'       => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals('Jl. Mawar No. 12, RT 02 RW 05, Desa Sukamaju', $booking->venue_address);
        $this->assertEquals('Dekat Masjid Al-Hidayah, gang sebelah minimarket', $booking->address_landmark);
        $this->assertEquals('Bpk. Hendra & Ibu Eni', $booking->parents_name);
        $this->assertEquals('@donimaya_wedding', $booking->instagram_account);
        $this->assertEquals('08:00 - 14:00 WIB', $booking->event_time);
        $this->assertEquals('Rekan Vendor MUA Sarah', $booking->vendor_name);
        $this->assertEquals('Sarah MUA Gallery', $booking->vendor_mua);
        $this->assertEquals('Barokah Floral', $booking->vendor_decor);
        $this->assertEquals('Lensa Cerita', $booking->vendor_photo_video);
        $this->assertEquals('MC Rama', $booking->vendor_mc_wo);
    }

    public function test_customer_can_create_booking_with_distance_transport_fee(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $eventDate = now()->addYears(2)->addMonths(1)->format('Y-m-d');

        // Distance 25 km:
        // <= 10 km free, remaining 15 km is 2 tiers of 10 km -> 2 * 300,000 = 600,000 transport fee
        $response = $this->post(route('booking.store'), [
            'customer_name'        => 'Rudi & Maya Slawi',
            'customer_phone'       => '081234567891',
            'venue_address'        => 'Jl. Pahlawan No. 45, Margasari',
            'delivery_distance_km' => 25,
            'event_date'           => $eventDate,
            'package_id'           => $package->id,
            'payment_type'         => 'lunas',
            'payment_proof'        => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $expectedTransportFee = 600000;
        $expectedGrandTotal = $package->base_price + $expectedTransportFee;

        $this->assertEquals(25, (float) $booking->delivery_distance_km);
        $this->assertEquals($expectedTransportFee, (float) $booking->transport_fee);
        $this->assertEquals($expectedGrandTotal, (float) $booking->grand_total);
        $this->assertEquals($expectedGrandTotal, (float) $booking->amount_paid);
    }

    public function test_customer_can_request_venue_survey_with_date_and_time_slot(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $eventDate = now()->addYears(2)->addMonths(2)->format('Y-m-d');
        $surveyDate = now()->addYears(2)->addMonths(1)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'customer_name'     => 'Fajar & Nita',
            'customer_phone'    => '081234567895',
            'venue_address'     => 'Jl. Gatot Subroto No. 10, Slawi',
            'event_date'        => $eventDate,
            'package_id'        => $package->id,
            'payment_type'      => 'lunas',
            'payment_proof'     => $file,
            'survey_requested'  => '1',
            'survey_date'       => $surveyDate,
            'survey_time_slot'  => 'morning',
            'survey_notes'      => 'Mohon kabari via WA 1 jam sebelum tiba, ada anjing penjaga.',
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertTrue((bool) $booking->survey_requested);
        $this->assertEquals($surveyDate, $booking->survey_date->format('Y-m-d'));
        $this->assertEquals('morning', $booking->survey_time_slot);
        $this->assertEquals('Mohon kabari via WA 1 jam sebelum tiba, ada anjing penjaga.', $booking->survey_notes);
        $this->assertEquals('requested', $booking->survey_status);
        $this->assertStringContainsString('Request Survey Lokasi', $booking->whatsapp_message);
    }

    public function test_venue_survey_fails_if_survey_date_is_on_or_after_event_date(): void
    {
        $package = Package::first();
        $file = UploadedFile::fake()->create('proof.png', 500, 'image/png');
        $eventDate = now()->addYears(2)->addMonths(3)->format('Y-m-d');
        $surveyDateAfterEvent = now()->addYears(2)->addMonths(3)->addDays(2)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'customer_name'     => 'Budi & Susi',
            'customer_phone'    => '081234567896',
            'venue_address'     => 'Jl. Ahmad Yani No. 5',
            'event_date'        => $eventDate,
            'package_id'        => $package->id,
            'payment_type'      => 'lunas',
            'payment_proof'     => $file,
            'survey_requested'  => '1',
            'survey_date'       => $surveyDateAfterEvent,
            'survey_time_slot'  => 'afternoon',
        ]);

        $response->assertSessionHasErrors('survey_date');
    }

    public function test_booking_success_page_renders_successfully(): void
    {
        $package = Package::first();
        $eventDate = now()->addMonths(3)->format('Y-m-d');
        $surveyDate = now()->addMonths(2)->format('Y-m-d');

        $booking = Booking::create([
            'invoice_number'        => 'NKB/11/99',
            'customer_name'         => 'Rizal & Hasna',
            'customer_phone'        => '081234567899',
            'venue_address'         => 'Jl. Pahlawan No. 10, Slawi',
            'address_landmark'      => 'Dekat Masjid Agung',
            'event_date'            => $eventDate,
            'duration_days'         => 2,
            'package_id'            => $package->id,
            'package_name'          => $package->name,
            'package_price'         => $package->base_price,
            'additional_day_charge' => 0,
            'addon_total_price'     => 0,
            'transport_fee'         => 0,
            'grand_total'           => $package->base_price,
            'amount_paid'           => 1000000,
            'remaining_balance'     => $package->base_price - 1000000,
            'payment_type'          => 'dp',
            'payment_proof_path'    => 'proofs/test.jpg',
            'status'                => 'pending_verification',
            'survey_requested'      => true,
            'survey_date'           => $surveyDate,
            'survey_time_slot'      => 'morning',
        ]);

        $response = $this->get(route('booking.success', $booking->invoice_number));

        $response->assertStatus(200);
        $response->assertSee('Reservasi Berhasil Diajukan');
        $response->assertSee('#NKB/11/99');
        $response->assertSee('Rizal & Hasna');
        $response->assertSee('Survey Lokasi:');
        $response->assertSee('Konfirmasi via WhatsApp');
        $response->assertSee(route('booking.receipt', $booking->invoice_number));
    }

    public function test_customer_can_create_booking_with_tent_color_and_operational_notes(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $file = UploadedFile::fake()->create('receipt.jpg', 500, 'image/jpeg');
        $eventDate = now()->addYears(2)->addDays(20)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'customer_name'     => 'Fajar & Nina',
            'customer_phone'    => '081299998888',
            'venue_address'     => 'Desa Danasari RT 02 / RW 01',
            'event_date'        => $eventDate,
            'package_id'        => $package->id,
            'payment_type'      => 'dp',
            'nominal_dp'        => 1000000,
            'payment_proof'     => $file,
            'tent_color_theme'  => 'Putih + Sage Green',
            'custom_tent_size'  => 'Modul 6x16m',
            'operational_notes' => 'Akses jalan kampung muatan pickup.',
            'vendor_name'       => 'Job Nadia',
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals('Putih + Sage Green', $booking->tent_color_theme);
        $this->assertEquals('Modul 6x16m', $booking->custom_tent_size);
        $this->assertEquals('Akses jalan kampung muatan pickup.', $booking->operational_notes);
        $this->assertEquals('Job Nadia', $booking->job_source);
    }

    public function test_custom_package_fails_validation_if_no_addons_selected(): void
    {
        Queue::fake();
        Storage::fake('public');

        $customPackage = Package::where('slug', 'custom-alat-saja')->orWhere('name', 'Custom')->first();
        $this->assertNotNull($customPackage);

        $file = UploadedFile::fake()->create('receipt.jpg', 500, 'image/jpeg');
        $eventDate = now()->addYears(2)->addDays(25)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'customer_name'  => 'Agus & Maya',
            'customer_phone' => '081288887777',
            'venue_address'  => 'Gedung Korpri Slawi',
            'event_date'     => $eventDate,
            'package_id'     => $customPackage->id,
            'addons'         => [],
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $response->assertSessionHasErrors('addons');
    }

    public function test_custom_package_succeeds_when_at_least_one_addon_selected(): void
    {
        Queue::fake();
        Storage::fake('public');

        $customPackage = Package::where('slug', 'custom-alat-saja')->orWhere('name', 'Custom')->first();
        $addon = Addon::first();
        $this->assertNotNull($customPackage);
        $this->assertNotNull($addon);

        $file = UploadedFile::fake()->create('receipt.jpg', 500, 'image/jpeg');
        $eventDate = now()->addYears(2)->addDays(26)->format('Y-m-d');

        $qty = 20;
        $totalPrice = $addon->unit_price * $qty;

        $response = $this->post(route('booking.store'), [
            'customer_name'  => 'Doni & Laras',
            'customer_phone' => '081277776666',
            'venue_address'  => 'Hotel Shangrila Tegal',
            'event_date'     => $eventDate,
            'package_id'     => $customPackage->id,
            'addons'         => [
                ['id' => $addon->id, 'qty' => $qty],
            ],
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals($totalPrice, $booking->grand_total);
        $this->assertCount(1, $booking->addons);
        $this->assertEquals($qty, $booking->addons->first()->quantity);
    }

    public function test_customer_can_create_booking_with_event_type_khitanan_and_child_name(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::first();
        $this->assertNotNull($package);

        $file = UploadedFile::fake()->create('receipt.jpg', 500, 'image/jpeg');
        $eventDate = now()->addYears(2)->addDays(28)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'event_type'     => 'khitanan',
            'child_name'     => 'Muhammad Fikri Pratama',
            'customer_name'  => 'Bpk. H. Ahmad & Ibu Siti',
            'customer_phone' => '081299998888',
            'venue_address'  => 'Jl. Dr. Soetomo No. 12, Slawi',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals('khitanan', $booking->event_type);
        $this->assertEquals('Khitanan / Sunatan', $booking->event_type_label);
        $this->assertEquals('Muhammad Fikri Pratama', $booking->child_name);
        $this->assertEquals('Bpk. H. Ahmad & Ibu Siti', $booking->customer_name);
    }

    public function test_customer_can_create_booking_with_event_type_sewa_alat(): void
    {
        Queue::fake();
        Storage::fake('public');

        $customPackage = Package::where('slug', 'custom-alat-saja')->orWhere('name', 'Custom')->first();
        $addon = Addon::first();
        $this->assertNotNull($customPackage);
        $this->assertNotNull($addon);

        $file = UploadedFile::fake()->create('receipt.jpg', 500, 'image/jpeg');
        $eventDate = now()->addYears(2)->addDays(30)->format('Y-m-d');

        $response = $this->post(route('booking.store'), [
            'event_type'     => 'sewa_alat',
            'customer_name'  => 'PT Barokah Logistik (PIC: Hendra)',
            'customer_phone' => '081377771111',
            'venue_address'  => 'Gedung Korpri Lt. 2, Slawi',
            'event_date'     => $eventDate,
            'package_id'     => $customPackage->id,
            'addons'         => [
                ['id' => $addon->id, 'qty' => 10],
            ],
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));

        $this->assertEquals('sewa_alat', $booking->event_type);
        $this->assertEquals('Sewa Alat Lepas', $booking->event_type_label);
    }

    public function test_duplicate_submission_with_same_token_does_not_create_two_bookings(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::where('base_price', '>', 0)->first();
        $eventDate = now()->addYears(2)->addDays(40)->format('Y-m-d');
        $token = 'test-idempotency-token-001';

        $payload = [
            'submission_token' => $token,
            'event_type'       => 'pernikahan',
            'customer_name'    => 'REZA & DIAN',
            'customer_phone'   => '081234567899',
            'event_date'       => $eventDate,
            'package_id'       => $package->id,
            'payment_type'     => 'lunas',
            'payment_proof'    => UploadedFile::fake()->create('proof1.jpg', 300, 'image/jpeg'),
        ];

        $firstResponse = $this->post(route('booking.store'), $payload);
        $firstBooking = Booking::latest('id')->first();
        $this->assertNotNull($firstBooking);
        $firstResponse->assertRedirect(route('booking.success', $firstBooking->invoice_number));

        // Rapid second submission with the exact same submission_token (double-click / retry)
        $payload['payment_proof'] = UploadedFile::fake()->create('proof2.jpg', 300, 'image/jpeg');
        $secondResponse = $this->post(route('booking.store'), $payload);

        $secondResponse->assertRedirect(route('booking.success', $firstBooking->invoice_number));
        $this->assertEquals(1, Booking::where('customer_name', 'REZA & DIAN')->count());
        Queue::assertPushed(SyncBookingToGoogleServicesJob::class, 1);
    }

    public function test_recent_duplicate_booking_from_same_client_is_deduplicated_even_when_quota_allows_multiple(): void
    {
        Queue::fake();
        Storage::fake('public');

        \App\Models\Setting::set('max_events_per_day', 3);

        $package = Package::where('base_price', '>', 0)->first();
        $eventDate = now()->addYears(2)->addDays(45)->format('Y-m-d');

        $firstResponse = $this->post(route('booking.store'), [
            'submission_token' => 'token-attempt-1',
            'event_type'       => 'pernikahan',
            'customer_name'    => 'REZA & DIAN',
            'customer_phone'   => '081255556666',
            'event_date'       => $eventDate,
            'package_id'       => $package->id,
            'payment_type'     => 'dp',
            'nominal_dp'       => 1500000,
            'payment_proof'    => UploadedFile::fake()->create('p1.jpg', 300, 'image/jpeg'),
        ]);

        $firstBooking = Booking::latest('id')->first();
        $firstResponse->assertRedirect(route('booking.success', $firstBooking->invoice_number));

        // User refreshes/goes back with a new token and submits the identical order 2 minutes later
        $secondResponse = $this->post(route('booking.store'), [
            'submission_token' => 'token-attempt-2',
            'event_type'       => 'pernikahan',
            'customer_name'    => 'REZA & DIAN',
            'customer_phone'   => '6281255556666',
            'event_date'       => $eventDate,
            'package_id'       => $package->id,
            'payment_type'     => 'dp',
            'nominal_dp'       => 1500000,
            'payment_proof'    => UploadedFile::fake()->create('p2.jpg', 300, 'image/jpeg'),
        ]);

        $secondResponse->assertRedirect(route('booking.success', $firstBooking->invoice_number));
        $this->assertEquals(1, Booking::whereDate('event_date', $eventDate)->count());
    }

    public function test_customer_can_upload_webp_payment_proof_up_to_5mb(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::where('base_price', '>', 0)->first();
        $eventDate = now()->addYears(2)->addDays(50)->format('Y-m-d');
        $file = UploadedFile::fake()->create('bukti-transfer.webp', 4500, 'image/webp');

        $response = $this->post(route('booking.store'), [
            'event_type'     => 'pernikahan',
            'customer_name'  => 'Raka & Putri',
            'customer_phone' => '081234567890',
            'venue_address'  => 'Jl. Pemuda No. 7, Slawi',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'lunas',
            'payment_proof'  => $file,
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('booking.success', $booking->invoice_number));
    }

    public function test_payment_proof_above_5mb_is_rejected(): void
    {
        Queue::fake();
        Storage::fake('public');

        $package = Package::where('base_price', '>', 0)->first();
        $eventDate = now()->addYears(2)->addDays(52)->format('Y-m-d');
        $oversizedFile = UploadedFile::fake()->create('bukti-besar.jpg', 5500, 'image/jpeg');

        $response = $this->from(route('booking.create'))->post(route('booking.store'), [
            'event_type'     => 'pernikahan',
            'customer_name'  => 'Raka & Putri',
            'customer_phone' => '081234567890',
            'venue_address'  => 'Jl. Pemuda No. 7, Slawi',
            'event_date'     => $eventDate,
            'package_id'     => $package->id,
            'payment_type'   => 'lunas',
            'payment_proof'  => $oversizedFile,
        ]);

        $response->assertSessionHasErrors('payment_proof');
    }
}

