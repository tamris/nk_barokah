<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_landing_page_renders_quiet_luxury_sections_and_whatsapp_first_flow(): void
    {
        $response = $this->get(route('landing'));

        $response->assertStatus(200);
        $response->assertSee('NK Barokah');
        $response->assertSee('Tentang NK Barokah');
        $response->assertSee('Layanan Utama');
        $response->assertSee('Galeri Karya');
        $response->assertSee('Pilihan Paket');
        $response->assertSee('Tenda Set');
        $response->assertSee('Tenda + Decor 8M');
        $response->assertSee('https://wa.me/', false);
        $response->assertSee('https://www.instagram.com/nkbarokah/', false);
        $response->assertSee('nkbarokah@gmail.com');

        // WhatsApp-first & private admin: landing page must NOT expose booking or admin login links
        $response->assertDontSee(route('booking.create'), false);
        $response->assertDontSee(route('admin.login'), false);
        $response->assertDontSee('Portal Tim');
    }

    public function test_landing_page_hides_internal_vendor_and_archived_packages(): void
    {
        Package::create([
            'name'        => 'Paket Rahasia Vendor',
            'slug'        => 'paket-rahasia-vendor',
            'base_price'  => 9900000,
            'description' => 'Internal only',
            'is_active'   => true,
            'is_public'   => false,
        ]);

        Package::create([
            'name'        => 'Paket Arsip Lama',
            'slug'        => 'paket-arsip-lama',
            'base_price'  => 3500000,
            'description' => 'Archived package',
            'is_active'   => false,
            'is_public'   => true,
        ]);

        $response = $this->get(route('landing'));

        $response->assertStatus(200);
        $response->assertDontSee('Paket Rahasia Vendor');
        $response->assertDontSee('Paket Arsip Lama');
    }

    public function test_landing_page_reflects_dynamic_business_settings(): void
    {
        Setting::set('min_dp_amount', 1500000);
        Setting::set('free_distance_km', 15);

        $response = $this->get(route('landing'));

        $response->assertStatus(200);
        $response->assertSee('1.500.000');
        $response->assertSee('15 km');
    }

    public function test_maintenance_503_page_renders_standalone_nk_barokah_view(): void
    {
        $html = view('errors.503')->render();

        $this->assertStringContainsString('Pemeliharaan Sistem', $html);
        $this->assertStringContainsString('NK Barokah', $html);
        $this->assertStringContainsString('https://wa.me/', $html);
        $this->assertStringContainsString('noindex, nofollow', $html);
        $this->assertStringContainsString('instagram.com/nkbarokah', $html);
    }
}
