<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::getAll();

        $adminWhatsappDigits = preg_replace('/\D/', '', (string) ($settings['admin_whatsapp'] ?? '6282255969313'));
        if (str_starts_with($adminWhatsappDigits, '0')) {
            $adminWhatsappDigits = '62' . substr($adminWhatsappDigits, 1);
        } elseif (!str_starts_with($adminWhatsappDigits, '62')) {
            $adminWhatsappDigits = '62' . $adminWhatsappDigits;
        }

        $makeWaUrl = fn (string $message): string => 'https://wa.me/' . $adminWhatsappDigits . '?text=' . rawurlencode($message);

        $waDisplay = Booking::formatDisplayPhone($adminWhatsappDigits);
        $waConsultUrl = $makeWaUrl(
            'Halo Admin NK Barokah, saya ingin konsultasi mengenai sewa tenda / perlengkapan acara. Boleh cek ketersediaan tanggalnya?'
        );
        $waCustomToolsUrl = $makeWaUrl(
            'Halo Admin NK Barokah, saya ingin konsultasi Sewa Alat Pesta Lepas (tanpa tenda) untuk acara indoor/gedung. Mohon infonya ya.'
        );

        $packages = Package::where('is_active', true)
            ->where('is_public', true)
            ->where('base_price', '>', 0)
            ->orderBy('base_price')
            ->get()
            ->map(function (Package $pkg) use ($makeWaUrl) {
                $formattedPrice = 'Rp ' . number_format((float) $pkg->base_price, 0, ',', '.');
                $pkg->wa_url = $makeWaUrl(
                    "Halo Admin NK Barokah, saya tertarik dengan {$pkg->name} ({$formattedPrice}). Boleh cek ketersediaan tanggalnya?"
                );

                return $pkg;
            });

        $activeAddonsCount = Addon::where('is_active', true)->count();

        // 4 Authentic Scrollytelling Service Chapters aligned with @nkbarokah real portfolio
        $storyChapters = [
            [
                'num'    => '01',
                'label'  => 'Tenda VVIP & Plafon',
                'title'  => 'VVIP Ombak, Benang & Ballroom',
                'desc'   => 'Konstruksi tenda bentang lebar dengan plafon arsitektural khas NK Barokah — mulai dari VVIP Ombak/Gelombang, VVIP Benang, VIP Tirai, hingga konsep Ballroom Hitam & Full Putih.',
                'spec'   => 'Bentang 60m² – 96m²+ · Loading Rapi H-2',
                'image'  => asset('images/landing/vvip-ombak-white.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya ingin konsultasi Paket Tenda VVIP (Ombak / Benang / Ballroom).'),
            ],
            [
                'num'    => '02',
                'label'  => 'Dekorasi Pelaminan',
                'title'  => 'Pelaminan Modern 6M & 8M',
                'desc'   => 'Panggung pelaminan modern berpanel rapi dengan rangkaian bunga segar, chandelier gantung, dan pencahayaan hangat yang menyatu harmonis dengan struktur tenda.',
                'spec'   => 'Paket All-In Tenda + Decor 6M / 8M',
                'image'  => asset('images/landing/pelaminan-modern-8m.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya ingin konsultasi Paket Tenda + Dekorasi Pelaminan 6M / 8M.'),
            ],
            [
                'num'    => '03',
                'label'  => 'Kursi & Tata Ruang Tamu',
                'title'  => 'Kursi Futura & Tirai Dinding Rapi',
                'desc'   => 'Kenyamanan tamu terjaga melalui jajaran kursi Futura bercover putih bersih, tirai dinding berlipat simetris, karpet jalan, serta sirkulasi sejuk kipas blower air.',
                'spec'   => 'Kursi Futura + Cover · Blower Air · Tirai Dinding',
                'image'  => asset('images/landing/banquet-futura-hall.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya ingin konsultasi kebutuhan kursi Futura, tirai, dan perlengkapan tamu.'),
            ],
            [
                'num'    => '04',
                'label'  => 'Khitanan, Instansi & Indoor',
                'title'  => 'Hall Prasmanan & Sewa Alat Lepas',
                'desc'   => 'Mendukung penuh acara khitanan, tasyakuran, instansi, hingga sewa perlengkapan satuan untuk gedung & hotel — lengkap dengan set prasmanan, panggung, sound system, dan genset.',
                'spec'   => 'Tenda Set 4×6m · Sewa Alat Indoor · Invoice Resmi',
                'image'  => asset('images/landing/hall-khitanan-prasmanan.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya ingin konsultasi untuk acara Khitanan / Instansi / Sewa Alat Pesta.'),
            ],
        ];

        // 8 Authentic Real Event Photographs from @nkbarokah (Balanced 3-Row Bento: 7+5, 4+4+4, 4+4+4)
        $galleryItems = [
            [
                'id'       => 'ballroom-hitam',
                'src'      => asset('images/landing/hero-ballroom-dark.webp'),
                'title'    => 'Tenda Ballroom Hitam & VVIP Benang',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Konsep ballroom gelap dramatis dengan instalasi VVIP Benang melayang dan deretan chandelier hangat.',
            ],
            [
                'id'       => 'pelaminan-8m',
                'src'      => asset('images/landing/pelaminan-modern-8m.webp'),
                'title'    => 'Pelaminan Modern Klasik 8M',
                'category' => 'pelaminan',
                'tag'      => 'Pelaminan',
                'caption'  => 'Pilar klasik ivory elegan dengan chandelier kristal, rangkaian bunga segar burgundy & blush, serta sofa pengantin mewah.',
            ],
            [
                'id'       => 'vvip-ombak-white',
                'src'      => asset('images/landing/vvip-ombak-white.webp'),
                'title'    => 'Plafon VVIP Ombak — White Vibes',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Lipatan plafon ombak putih arsitektural yang bersih, lapang, dan elegan di siang hari.',
            ],
            [
                'id'       => 'vvip-benang-dome',
                'src'      => asset('images/landing/vvip-benang-dome.webp'),
                'title'    => 'Dome Ombak & Tirai Benang',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Perpaduan plafon gelap, kubah ombak putih bertingkat, tirai benang, dan aksen cahaya keemasan.',
            ],
            [
                'id'       => 'pelaminan-emerald-6m',
                'src'      => asset('images/landing/pelaminan-emerald-6m.webp'),
                'title'    => 'Pelaminan Putih & Emerald 6M',
                'category' => 'pelaminan',
                'tag'      => 'Pelaminan',
                'caption'  => 'Pelaminan modern putih-emerald di bawah hamparan plafon VVIP Ombak putih dan aksen merpati gantung.',
            ],
            [
                'id'       => 'vvip-ombak-botanical',
                'src'      => asset('images/landing/vvip-ombak-botanical.webp'),
                'title'    => 'Plafon Ombak & Botanical Dome',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Gelombang kain putih berlapis membingkai rangkaian bunga & dedaunan gantung di titik tengah tenda.',
            ],
            [
                'id'       => 'banquet-futura',
                'src'      => asset('images/landing/banquet-futura-hall.webp'),
                'title'    => 'Tata Ruang Tamu & Kursi Futura',
                'category' => 'banquet',
                'tag'      => 'Banquet',
                'caption'  => 'Barisan kursi Futura bercover rapi di bawah plafon kain ivory, tirai benang, dan chandelier hangat.',
            ],
            [
                'id'       => 'hall-prasmanan',
                'src'      => asset('images/landing/hall-khitanan-prasmanan.webp'),
                'title'    => 'Hall Resepsi & Area Prasmanan',
                'category' => 'banquet',
                'tag'      => 'Banquet',
                'caption'  => 'Hall resepsi lengkap dengan plafon krem-putih, pondokan gubukan, set prasmanan, kipas tempel, dan lorong karpet rapi.',
            ],
            [
                'id'       => 'vvip-gelombang-crimson',
                'src'      => asset('images/landing/vvip-gelombang-1.webp'),
                'title'    => 'Tenda VVIP Gelombang — Crimson & Gold',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Plafon VVIP Gelombang berlipat putih dengan kubah lampu LED keemasan, chandelier antik, dan pelaminan ukir klasik.',
            ],
            [
                'id'       => 'vvip-gelombang-pastel',
                'src'      => asset('images/landing/vvip-gelombang-2.webp'),
                'title'    => 'Tenda VVIP Gelombang — Pastel Ivory',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Konstruksi Tenda VVIP Gelombang berlapis dengan kubah cahaya lotus hangat yang memayungi pelaminan klasik ivory pastel.',
            ],
        ];

        $mapsUrl = !empty($settings['warehouse_maps_url'])
            ? (string) $settings['warehouse_maps_url']
            : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('NK Barokah Tenda, Slawi Kulon, Tegal');

        return view('landing.index', compact(
            'packages',
            'activeAddonsCount',
            'settings',
            'waDisplay',
            'waConsultUrl',
            'waCustomToolsUrl',
            'storyChapters',
            'galleryItems',
            'mapsUrl'
        ));
    }
}
