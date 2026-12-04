<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorAndCustomPackageTest extends TestCase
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

    public function test_internal_vendor_package_is_hidden_and_blocked_on_public_form_but_usable_by_owner(): void
    {
        Queue::fake();
        Storage::fake('public');

        $owner = $this->createOwner();

        // Owner creates an Internal / Vendor Only package
        $this->actingAs($owner)->post(route('admin.packages.store'), [
            'name'        => 'Paket Grosir Vendor WO A',
            'base_price'  => '4.500.000',
            'description' => 'Rangka tenda VIP 6x10 + kain putih khusus rekanan WO',
            'is_public'   => '0',
        ])->assertRedirect();

        $vendorPkg = Package::where('name', 'Paket Grosir Vendor WO A')->firstOrFail();
        $this->assertFalse($vendorPkg->is_public);
        $this->assertTrue($vendorPkg->is_active);

        // Public booking form MUST NOT show the internal vendor package
        $this->get(route('booking.create'))
            ->assertOk()
            ->assertDontSee('Paket Grosir Vendor WO A');

        // Public POST /booking MUST reject attempts to submit an internal package ID
        $this->post(route('booking.store'), [
            'event_type'     => 'pernikahan',
            'customer_name'  => 'TAMPER TEST',
            'customer_phone' => '081234567890',
            'event_date'     => now()->addDays(10)->format('Y-m-d'),
            'package_id'     => $vendorPkg->id,
            'payment_type'   => 'lunas',
            'payment_proof'  => UploadedFile::fake()->image('proof.jpg'),
        ])->assertSessionHasErrors(['package_id']);

        // Owner CAN select this internal package via Manual Booking (+ New Booking)
        $this->actingAs($owner)->post(route('admin.bookings.store'), [
            'event_type'     => 'pernikahan',
            'customer_name'  => 'KLIEN VENDOR WO A',
            'customer_phone' => '081234567899',
            'event_date'     => now()->addDays(12)->format('Y-m-d'),
            'package_mode'   => 'catalog',
            'package_id'     => $vendorPkg->id,
            'payment_type'   => 'dp',
            'nominal_dp'     => 1500000,
            'status'         => 'confirmed',
        ])->assertRedirect();

        $booking = Booking::where('customer_name', 'KLIEN VENDOR WO A')->firstOrFail();
        $this->assertEquals($vendorPkg->id, $booking->package_id);
        $this->assertEquals(4500000, (int) $booking->package_price);
        $this->assertFalse($booking->is_custom_package);
    }

    public function test_owner_can_create_and_edit_custom_vendor_package_with_custom_price_details_and_discounts(): void
    {
        Queue::fake();

        $owner = $this->createOwner();
        $eventDate = now()->addDays(15)->format('Y-m-d');

        // Owner creates a one-off Custom Vendor Package booking with 10% vendor discount + Rp 200.000 owner discount
        $this->actingAs($owner)->post(route('admin.bookings.store'), [
            'event_type'             => 'pernikahan',
            'customer_name'          => 'VENDOR MUA SINAR',
            'customer_phone'         => '0812-9876-5432',
            'event_date'             => $eventDate,
            'event_end_date'         => $eventDate,
            'package_mode'           => 'custom',
            'custom_package_name'    => 'Paket Deal Khusus Vendor MUA',
            'custom_package_price'   => '6.000.000',
            'custom_package_details' => 'Tenda VIP 8x12m, 150 Kursi Futura, Panggung 4x6m, Tanpa Pelaminan',
            'transport_fee'          => '200.000',
            'discount_percent'       => 10,
            'owner_discount'         => '180.000',
            'payment_type'           => 'dp',
            'nominal_dp'             => '2.000.000',
            'status'                 => 'confirmed',
            'job_source'             => 'Vendor MUA Sinar',
        ])->assertRedirect();

        $booking = Booking::where('customer_name', 'VENDOR MUA SINAR')->firstOrFail();

        // Gross = 6.000.000 + 200.000 = 6.200.000
        // Vendor discount 10% = 620.000 -> 5.580.000
        // Owner discount = 180.000 -> Grand Total = 5.400.000
        $this->assertTrue($booking->is_custom_package);
        $this->assertSame('081298765432', $booking->customer_phone);
        $this->assertSame('Paket Deal Khusus Vendor MUA', $booking->package_name);
        $this->assertEquals(6000000, (int) $booking->package_price);
        $this->assertSame('Tenda VIP 8x12m, 150 Kursi Futura, Panggung 4x6m, Tanpa Pelaminan', $booking->custom_package_details);
        $this->assertSame($booking->custom_package_details, $booking->effective_package_description);
        $this->assertEquals(620000, (int) $booking->discount_amount);
        $this->assertEquals(180000, (int) $booking->owner_discount);
        $this->assertEquals(5400000, (int) $booking->grand_total);
        $this->assertEquals(2000000, (int) $booking->amount_paid);
        $this->assertEquals(3400000, (int) $booking->remaining_balance);

        // Hidden system package must NOT appear on public /booking
        $this->get(route('booking.create'))
            ->assertOk()
            ->assertDontSee('Paket Deal Khusus Vendor MUA')
            ->assertDontSee('Paket Khusus / Custom');

        // SPK Surat Jalan must show custom package name AND custom details
        $this->actingAs($owner)->get(route('admin.bookings.spk', $booking->id))
            ->assertOk()
            ->assertSee('Paket Deal Khusus Vendor MUA')
            ->assertSee('Tenda VIP 8x12m, 150 Kursi Futura, Panggung 4x6m, Tanpa Pelaminan');

        // PDF Receipt downloads cleanly with custom package
        $this->get(route('booking.receipt', $booking->invoice_number))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Owner edits the custom package price & specs in Edit Booking
        $this->actingAs($owner)->put(route('admin.bookings.update', $booking->id), [
            'event_type'             => 'pernikahan',
            'customer_name'          => 'VENDOR MUA SINAR',
            'customer_phone'         => '0812-9876-5432',
            'event_date'             => $eventDate,
            'event_end_date'         => $eventDate,
            'package_mode'           => 'custom',
            'custom_package_name'    => 'Paket Deal Revisi 10x12',
            'custom_package_price'   => '7.000.000',
            'custom_package_details' => 'Tenda VIP 10x12m + 200 Kursi Futura',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertTrue($booking->is_custom_package);
        $this->assertSame('Paket Deal Revisi 10x12', $booking->package_name);
        $this->assertEquals(7000000, (int) $booking->package_price);
        $this->assertSame('Tenda VIP 10x12m + 200 Kursi Futura', $booking->custom_package_details);
        // Gross = 7.200.000 -> -10% (720.000) = 6.480.000 -> -180.000 = 6.300.000
        $this->assertEquals(6300000, (int) $booking->grand_total);
    }
}
