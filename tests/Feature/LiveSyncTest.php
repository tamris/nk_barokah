<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveSyncTest extends TestCase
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

    private function createBooking(array $overrides = []): Booking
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
            'customer_name'         => 'ANDI & RINA',
            'customer_phone'        => '081234567890',
            'customer_email'        => 'andi@example.com',
            'event_date'            => '2026-12-20',
            'event_end_date'        => '2026-12-21',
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
            'amount_paid'           => 3000000,
            'remaining_balance'     => 7000000,
            'status'                => 'pending_verification',
            'payment_proof_path'    => '',
            'venue_address'         => 'Jl. Slawi No. 1',
        ], $overrides));
    }

    public function test_guest_cannot_access_live_sync_endpoint(): void
    {
        $this->get(route('admin.bookings.live_sync'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_owner_live_sync_returns_unchanged_then_detects_new_customer_booking(): void
    {
        $owner = $this->createOwner();

        // Initial poll with empty sig returns full payload + signature
        $first = $this->actingAs($owner)->getJson(route('admin.bookings.live_sync'));
        $first->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonCount(0, 'allBookings');

        $sig1 = $first->json('signature');
        $this->assertNotEmpty($sig1);

        // Second poll with matching sig returns minimal unchanged response
        $unchanged = $this->actingAs($owner)->getJson(route('admin.bookings.live_sync', ['sig' => $sig1]));
        $unchanged->assertOk()
            ->assertExactJson([
                'changed'   => false,
                'signature' => $sig1,
            ]);

        // Customer submits a new booking
        $this->createBooking([
            'invoice_number' => 'NKB/12/09',
            'customer_name'  => 'CITRA & DANI',
            'status'         => 'pending_verification',
        ]);

        // Next poll with old sig immediately returns changed=true with new booking & notification count
        $updated = $this->actingAs($owner)->getJson(route('admin.bookings.live_sync', ['sig' => $sig1]));
        $updated->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonCount(1, 'allBookings')
            ->assertJsonPath('allBookings.0.code', 'NKB/12/09')
            ->assertJsonPath('metrics.pending_count', 1)
            ->assertJsonPath('notifications.urgent_count', 1);

        $this->assertNotSame($sig1, $updated->json('signature'));
    }

    public function test_field_staff_live_sync_hides_pending_bookings_and_owner_financials(): void
    {
        $staff = $this->createStaff();

        $this->createBooking([
            'invoice_number' => 'NKB/12/10',
            'customer_name'  => 'PENDING CLIENT',
            'status'         => 'pending_verification',
        ]);

        $this->createBooking([
            'invoice_number' => 'NKB/12/11',
            'customer_name'  => 'CONFIRMED CLIENT',
            'status'         => 'confirmed',
        ]);

        $res = $this->actingAs($staff)->getJson(route('admin.bookings.live_sync'));
        $res->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonCount(1, 'allBookings')
            ->assertJsonPath('allBookings.0.code', 'NKB/12/11')
            ->assertJsonCount(0, 'crewWagesList')
            ->assertJsonCount(0, 'cashFlowTransactions')
            ->assertJsonCount(0, 'notifications.action_required');
    }
}
