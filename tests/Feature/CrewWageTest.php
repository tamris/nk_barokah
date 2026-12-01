<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingCrewWage;
use App\Models\Package;
use App\Models\User;
use App\Services\AdminDashboardService;
use App\Services\BookingResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrewWageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_owner_can_record_toggle_and_delete_booking_crew_wages_without_changing_client_invoice(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/11/WAGE01',
            'customer_name'      => 'BUDI & CITRA',
            'customer_phone'     => '081234567890',
            'event_date'         => now()->addDays(15)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 7000000,
            'addon_total_price'  => 0,
            'grand_total'        => 7000000,
            'amount_paid'        => 2000000,
            'remaining_balance'  => 5000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => 'proofs/dummy.jpg',
            'status'             => 'confirmed',
        ]);

        // 1. Add VIP wage using P x L (6 x 8 = 48 m² @ Rp 15.000 = Rp 720.000)
        $this->actingAs($owner)->post(route('admin.bookings.crew_wages.store', $booking->id), [
            'wage_type_name' => 'VIP',
            'unit'           => 'm²',
            'length_m'       => '6',
            'width_m'        => '8',
            'rate_per_meter' => '15.000',
            'notes'          => 'Tenda tamu utama',
        ])->assertRedirect(route('admin.bookings.index', ['tab' => 'crew_wages']))
          ->assertSessionHas('success');

        // 2. Add VVIP wage with direct meter input (36 m² @ Rp 22.000 = Rp 792.000)
        $this->actingAs($owner)->post(route('admin.bookings.crew_wages.store', $booking->id), [
            'wage_type_name' => 'VVIP Pelaminan',
            'unit'           => 'm²',
            'meters'         => '36',
            'rate_per_meter' => '22.000',
        ])->assertRedirect(route('admin.bookings.index', ['tab' => 'crew_wages']))
          ->assertSessionHas('success');

        // Client financials must remain 100% untouched!
        $booking->refresh();
        $this->assertEquals(7000000, (float) $booking->grand_total);
        $this->assertEquals(5000000, (float) $booking->remaining_balance);

        $wages = BookingCrewWage::where('booking_id', $booking->id)->orderBy('id')->get();
        $this->assertCount(2, $wages);
        $this->assertEquals(48.0, (float) $wages[0]->meters);
        $this->assertEquals(720000.0, (float) $wages[0]->subtotal);
        $this->assertEquals(792000.0, (float) $wages[1]->subtotal);

        // Verify Owner global metrics & crewWagesPayload (revenue stays gross 2.000.000, net_revenue reflects paid wages)
        $ownerData = app(AdminDashboardService::class)->getDashboardData(true);
        $this->assertCount(2, $ownerData['crewWagesPayload']);
        $this->assertEquals(2000000.0, $ownerData['metrics']['revenue']);
        $this->assertEquals(1512000.0, $ownerData['metrics']['total_crew_wages']);
        $this->assertEquals(0.0, $ownerData['metrics']['total_crew_wages_paid']);
        $this->assertEquals(1512000.0, $ownerData['metrics']['total_crew_wages_unpaid']);
        $this->assertEquals(2000000.0, $ownerData['metrics']['net_revenue']);
        $this->assertEquals(488000.0, $ownerData['metrics']['net_after_all_wages']);

        // 3. Toggle first wage entry as PAID -> net_revenue deducts 720.000 transparently!
        $this->actingAs($owner)->patch(route('admin.bookings.crew_wages.toggle_paid', [
            'id'      => $booking->id,
            'wage_id' => $wages[0]->id,
        ]))->assertRedirect(route('admin.bookings.index', ['tab' => 'crew_wages']))
          ->assertSessionHas('success');

        $wages[0]->refresh();
        $this->assertTrue($wages[0]->is_paid);
        $this->assertNotNull($wages[0]->paid_at);

        $afterPaidData = app(AdminDashboardService::class)->getDashboardData(true);
        $this->assertEquals(720000.0, $afterPaidData['metrics']['total_crew_wages_paid']);
        $this->assertEquals(792000.0, $afterPaidData['metrics']['total_crew_wages_unpaid']);
        $this->assertEquals(1280000.0, $afterPaidData['metrics']['net_revenue']);

        // Verify Finance dropdown & Crew Wages tab render cleanly for Owner
        $this->actingAs($owner)->get(route('admin.bookings.index', ['tab' => 'crew_wages']))
            ->assertStatus(200)
            ->assertSee('Finance')
            ->assertSee('Crew Wages')
            ->assertSee('Record Crew Wage');

        // 4. Delete second wage entry
        $this->actingAs($owner)->delete(route('admin.bookings.crew_wages.delete', [
            'id'      => $booking->id,
            'wage_id' => $wages[1]->id,
        ]))->assertRedirect(route('admin.bookings.index', ['tab' => 'crew_wages']))
          ->assertSessionHas('success');

        $this->assertDatabaseCount('booking_crew_wages', 1);
    }

    public function test_cancelled_booking_blocks_adding_crew_wage(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/11/WAGECAN',
            'customer_name'      => 'BATAL',
            'customer_phone'     => '081234567891',
            'event_date'         => now()->addDays(20)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 0,
            'remaining_balance'  => 5000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'rejected',
        ]);

        $this->actingAs($owner)->post(route('admin.bookings.crew_wages.store', $booking->id), [
            'wage_type_name' => 'VIP',
            'meters'         => '20',
            'rate_per_meter' => '15000',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('booking_crew_wages', 0);
    }

    public function test_field_staff_is_forbidden_and_cannot_see_crew_wages(): void
    {
        $staff = User::where('role', User::ROLE_STAFF)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/11/STAFFHIDE',
            'customer_name'      => 'CONFIRMED CLIENT',
            'customer_phone'     => '081234567892',
            'event_date'         => now()->addDays(20)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 2000000,
            'remaining_balance'  => 3000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
        ]);

        $wage = $booking->crewWages()->create([
            'wage_type_name' => 'VIP',
            'unit'           => 'm²',
            'meters'         => 40,
            'rate_per_meter' => 15000,
            'subtotal'       => 600000,
            'is_paid'        => false,
        ]);

        // Staff dashboard payload hides all crew wage details
        $staffData = app(AdminDashboardService::class)->getDashboardData(false);
        $bPayload = collect($staffData['bookingsPayload'])->firstWhere('id', $booking->id);
        $this->assertEmpty($bPayload['crew_wages']);
        $this->assertEquals(0.0, $bPayload['crew_wages_total']);

        // Staff is blocked from all crew wage endpoints
        $this->actingAs($staff)->post(route('admin.bookings.crew_wages.store', $booking->id), ['wage_type_name' => 'VIP', 'meters' => 10, 'rate_per_meter' => 1000])->assertForbidden();
        $this->actingAs($staff)->patch(route('admin.bookings.crew_wages.toggle_paid', ['id' => $booking->id, 'wage_id' => $wage->id]))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.bookings.crew_wages.delete', ['id' => $booking->id, 'wage_id' => $wage->id]))->assertForbidden();
    }

    public function test_booking_reset_clears_booking_crew_wages(): void
    {
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/11/RESETWAGE',
            'customer_name'      => 'RESET ME',
            'customer_phone'     => '081234567893',
            'event_date'         => now()->addDays(25)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 5000000,
            'remaining_balance'  => 0,
            'payment_type'       => 'lunas',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
        ]);

        $booking->crewWages()->create([
            'wage_type_name' => 'Tipe A',
            'unit'           => 'm²',
            'meters'         => 50,
            'rate_per_meter' => 10000,
            'subtotal'       => 500000,
            'is_paid'        => false,
        ]);

        app(BookingResetService::class)->resetAll(confirmed: true, deleteProofFiles: false);

        $this->assertDatabaseCount('booking_crew_wages', 0);
    }
}
