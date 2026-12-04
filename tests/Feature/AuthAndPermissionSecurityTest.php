<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthAndPermissionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        RateLimiter::clear('admin-login:127.0.0.1');
    }

    public function test_default_pin_123456_cannot_bypass_or_reset_changed_owner_pin(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();
        $owner->pin = '789012';
        $owner->save();

        // Attempting old default PIN 123456 MUST fail and NOT reset the PIN
        $this->post(route('admin.login.post'), ['pin' => '123456'])
            ->assertSessionHasErrors('pin');

        $this->assertGuest();
        $this->assertTrue(Hash::check('789012', $owner->fresh()->pin));
        $this->assertFalse(Hash::check('123456', $owner->fresh()->pin));

        // Actual new PIN still logs in cleanly
        $this->post(route('admin.login.post'), ['pin' => '789012'])
            ->assertRedirect(route('admin.bookings.index'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_login_rate_limiter_blocks_brute_force_after_five_failed_attempts(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('admin.login.post'), ['pin' => '00000' . $i])
                ->assertSessionHasErrors('pin');
            $this->assertGuest();
        }

        // 6th attempt is throttled even if valid PIN is entered
        $response = $this->post(route('admin.login.post'), ['pin' => '123456']);
        $response->assertSessionHasErrors('pin');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('pin'));
        $this->assertGuest();
    }

    public function test_disabled_staff_active_session_is_immediately_invalidated(): void
    {
        $staff = User::where('role', User::ROLE_STAFF)->firstOrFail();
        $this->actingAs($staff);

        // Owner disables staff account while staff is logged in
        $staff->update(['is_active' => false]);

        // Next web request immediately logs out & redirects to login
        $this->get(route('admin.bookings.index'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('pin');
        $this->assertGuest();

        // Next JSON polling request returns 403
        $this->actingAs($staff->fresh())
            ->getJson(route('admin.bookings.live_sync'))
            ->assertForbidden();
        $this->assertGuest();
    }

    public function test_field_staff_cannot_access_or_modify_pending_or_rejected_bookings_by_id(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();
        $staff = User::where('role', User::ROLE_STAFF)->firstOrFail();
        $package = Package::where('base_price', '>', 0)->firstOrFail();

        $pendingBooking = Booking::create([
            'invoice_number'     => 'NKB/12/IDOR01',
            'customer_name'      => 'PENDING PRIVATE',
            'customer_phone'     => '081200009999',
            'event_date'         => now()->addDays(10)->toDateString(),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => $package->base_price,
            'addon_total_price'  => 0,
            'grand_total'        => $package->base_price,
            'amount_paid'        => 1000000,
            'remaining_balance'  => $package->base_price - 1000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'pending_verification',
        ]);

        // Field staff must get 403 on all direct booking ID endpoints for pending_verification
        $this->actingAs($staff)->get(route('admin.bookings.show', $pendingBooking->id))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.bookings.spk', $pendingBooking->id))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.bookings.operations', $pendingBooking->id), [
            'operational_notes' => 'Unauthorized edit',
        ])->assertForbidden();
        $this->actingAs($staff)->post(route('admin.bookings.survey_status', $pendingBooking->id), [
            'survey_status' => 'completed',
        ])->assertForbidden();
        $this->actingAs($staff)->post(route('admin.bookings.addons.store', $pendingBooking->id), [
            'addon_name' => 'Kursi',
            'quantity'   => 10,
            'unit_price' => 10000,
        ])->assertForbidden();

        // Owner still has full access
        $this->actingAs($owner)->get(route('admin.bookings.spk', $pendingBooking->id))->assertOk();
    }

    public function test_idle_session_over_eight_hours_auto_logs_out_with_message_and_live_sync_does_not_extend_clock(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();

        // 1. Login sets admin_last_activity_at and does not force permanent remember token
        $this->post(route('admin.login.post'), ['pin' => '123456'])
            ->assertRedirect(route('admin.bookings.index'));
        $this->assertAuthenticatedAs($owner);

        // 2. Background live-sync must NOT reset admin_last_activity_at
        $sevenHoursAgo = now()->subHours(7)->timestamp;
        $this->withSession(['admin_last_activity_at' => $sevenHoursAgo])
            ->getJson(route('admin.bookings.live_sync'))
            ->assertOk();
        $this->assertEquals($sevenHoursAgo, session('admin_last_activity_at'));

        // 3. After 8+ hours idle, live-sync returns 401 expired JSON and logs out
        $nineHoursAgo = now()->subHours(9)->timestamp;
        $this->withSession(['admin_last_activity_at' => $nineHoursAgo])
            ->getJson(route('admin.bookings.live_sync'))
            ->assertStatus(401)
            ->assertJson(['expired' => true]);
        $this->assertGuest();

        // 4. Web navigation after 8+ hours idle redirects to /admin/login?expired=1 with friendly banner
        $webResponse = $this->actingAs($owner)
            ->withSession(['admin_last_activity_at' => $nineHoursAgo])
            ->get(route('admin.bookings.index'));

        $webResponse->assertRedirect(route('admin.login', ['expired' => 1]));
        $webResponse->assertSessionHas('session_expired');
        $this->assertGuest();

        // 5. Login page displays the auto-logout explanation message
        $this->get(route('admin.login', ['expired' => 1]))
            ->assertOk()
            ->assertSee(__('admin.login.session_expired'));
    }
}
