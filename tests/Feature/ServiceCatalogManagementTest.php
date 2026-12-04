<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ServiceCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner NK Barokah',
            'email' => 'owner@nkbarokah.test',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_OWNER,
            'pin' => Hash::make('123456'),
            'is_active' => true,
        ]);

        $this->staff = User::create([
            'name' => 'Field Crew',
            'email' => 'crew@nkbarokah.test',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_STAFF,
            'pin' => Hash::make('222222'),
            'is_active' => true,
        ]);
    }

    public function test_owner_can_create_and_update_addon_with_explicit_category_synced_to_public_booking(): void
    {
        $createRes = $this->actingAs($this->owner)
            ->post(route('admin.addons.store'), [
                'name' => 'Genset Silent 20 KVA',
                'category' => 'sound',
                'unit' => 'unit',
                'unit_price' => '1.250.000',
            ]);

        $createRes->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons']));

        $addon = Addon::where('name', 'Genset Silent 20 KVA')->firstOrFail();
        $this->assertSame('sound', $addon->category);
        $this->assertEquals(1250000, (float) $addon->unit_price);

        // Public booking form receives the exact DB category (HTML-escaped inside x-data attribute)
        $publicRes = $this->get(route('booking.create'));
        $publicRes->assertOk();
        $publicRes->assertSee('"name":"Genset Silent 20 KVA"');
        $publicRes->assertSee('"category":"sound"');

        // Owner updates category to kipas (e.g. re-categorizing equipment)
        $updateRes = $this->actingAs($this->owner)
            ->put(route('admin.addons.update', $addon->id), [
                'name' => 'AC Standing 5PK',
                'category' => 'kipas',
                'unit' => 'unit',
                'unit_price' => '750000',
            ]);

        $updateRes->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons']));
        $addon->refresh();
        $this->assertSame('AC Standing 5PK', $addon->name);
        $this->assertSame('kipas', $addon->category);
    }

    public function test_archived_package_and_addon_are_hidden_from_public_form_and_can_be_restored(): void
    {
        $package = Package::create([
            'name' => 'Paket Arsip Test',
            'slug' => 'paket-arsip-test',
            'base_price' => 5000000,
            'description' => 'Test package',
            'is_active' => true,
            'is_public' => true,
        ]);

        $addon = Addon::create([
            'name' => 'Kursi Tiffany Gold',
            'category' => 'kursi_meja',
            'unit' => 'unit',
            'unit_price' => 35000,
            'is_active' => true,
        ]);

        // Archive both
        $this->actingAs($this->owner)->patch(route('admin.packages.toggle', $package->id))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages']));
        $this->actingAs($this->owner)->patch(route('admin.addons.toggle', $addon->id))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons']));

        $this->assertFalse($package->fresh()->is_active);
        $this->assertFalse($addon->fresh()->is_active);

        // Neither appears on public booking form while archived
        $publicRes = $this->get(route('booking.create'));
        $publicRes->assertOk();
        $publicRes->assertDontSee('Paket Arsip Test');
        $publicRes->assertDontSee('Kursi Tiffany Gold');

        // Restore both
        $this->actingAs($this->owner)->patch(route('admin.packages.toggle', $package->id));
        $this->actingAs($this->owner)->patch(route('admin.addons.toggle', $addon->id));

        $this->assertTrue($package->fresh()->is_active);
        $this->assertTrue($addon->fresh()->is_active);

        $publicResAfter = $this->get(route('booking.create'));
        $publicResAfter->assertSee('Paket Arsip Test');
        $publicResAfter->assertSee('Kursi Tiffany Gold');
    }

    public function test_unused_package_and_addon_can_be_permanently_deleted_but_used_ones_are_protected(): void
    {
        $unusedPkg = Package::create([
            'name' => 'Paket Belum Dipakai',
            'slug' => 'paket-belum-dipakai',
            'base_price' => 3000000,
            'is_active' => true,
            'is_public' => true,
        ]);

        $usedPkg = Package::create([
            'name' => 'Paket Sudah Dipakai',
            'slug' => 'paket-sudah-dipakai',
            'base_price' => 4500000,
            'is_active' => true,
            'is_public' => true,
        ]);

        $unusedAddon = Addon::create([
            'name' => 'Karpet Merah VIP',
            'category' => 'panggung',
            'unit' => 'meter',
            'unit_price' => 25000,
            'is_active' => true,
        ]);

        $usedAddon = Addon::create([
            'name' => 'Blower Air 30 Inch',
            'category' => 'kipas',
            'unit' => 'unit',
            'unit_price' => 300000,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'invoice_number' => 'NKB/12/99',
            'customer_name' => 'Klien History',
            'customer_phone' => '081234567890',
            'venue_address' => 'Slawi, Tegal',
            'event_date' => now()->addDays(10)->toDateString(),
            'event_end_date' => now()->addDays(10)->toDateString(),
            'package_id' => $usedPkg->id,
            'package_name' => $usedPkg->name,
            'package_price' => 4500000,
            'duration_days' => 1,
            'additional_day_charge' => 0,
            'addon_total_price' => 300000,
            'transport_fee' => 0,
            'grand_total' => 4800000,
            'amount_paid' => 1000000,
            'remaining_balance' => 3800000,
            'payment_type' => 'dp',
            'payment_proof_path' => 'proofs/dummy.jpg',
            'status' => 'confirmed',
        ]);

        BookingAddon::create([
            'booking_id' => $booking->id,
            'addon_id' => $usedAddon->id,
            'addon_name' => $usedAddon->name,
            'quantity' => 1,
            'unit_price' => 300000,
            'subtotal' => 300000,
        ]);

        // Unused items CAN be permanently deleted
        $this->actingAs($this->owner)
            ->delete(route('admin.packages.destroy', $unusedPkg->id))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('packages', ['id' => $unusedPkg->id]);

        $this->actingAs($this->owner)
            ->delete(route('admin.addons.destroy', $unusedAddon->id))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('addons', ['id' => $unusedAddon->id]);

        // Used items are BLOCKED from permanent deletion (must archive instead)
        $this->actingAs($this->owner)
            ->delete(route('admin.packages.destroy', $usedPkg->id))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $usedPkg->id]);

        $this->actingAs($this->owner)
            ->delete(route('admin.addons.destroy', $usedAddon->id))
            ->assertRedirect(route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('addons', ['id' => $usedAddon->id]);
    }

    public function test_field_staff_cannot_delete_packages_or_addons(): void
    {
        $pkg = Package::create([
            'name' => 'Paket Guard',
            'slug' => 'paket-guard',
            'base_price' => 2000000,
            'is_active' => true,
            'is_public' => true,
        ]);

        $addon = Addon::create([
            'name' => 'Meja Bundar',
            'category' => 'kursi_meja',
            'unit' => 'unit',
            'unit_price' => 50000,
            'is_active' => true,
        ]);

        $this->actingAs($this->staff)
            ->delete(route('admin.packages.destroy', $pkg->id))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->delete(route('admin.addons.destroy', $addon->id))
            ->assertForbidden();

        $this->assertDatabaseHas('packages', ['id' => $pkg->id]);
        $this->assertDatabaseHas('addons', ['id' => $addon->id]);
    }
}
