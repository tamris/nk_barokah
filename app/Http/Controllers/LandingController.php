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
            'Halo Admin NK Barokah, saya mau cek tanggal kosong untuk acara saya. Boleh dibantu infonya?'
        );
        $waCustomToolsUrl = $makeWaUrl(
            'Halo Admin NK Barokah, saya mau cek stok & harga sewa alat pesta satuan (tanpa tenda). Boleh kirim daftarnya?'
        );

        $packages = Package::where('is_active', true)
            ->where('is_public', true)
            ->where('base_price', '>', 0)
            ->orderBy('base_price')
            ->get()
            ->map(function (Package $pkg) use ($makeWaUrl) {
                $formattedPrice = 'Rp ' . number_format((float) $pkg->base_price, 0, ',', '.');
                $pkg->wa_url = $makeWaUrl(
                    "Halo Admin NK Barokah, saya mau cek tanggal kosong untuk {$pkg->name} ({$formattedPrice}). Masih tersedia?"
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
                'desc'   => 'Mau nuansa putih terang yang lapang atau ballroom hitam yang dramatis? Pilihan plafon VVIP Ombak, Gelombang, Benang, sampai VIP Tirai siap disesuaikan dengan luas halaman Anda.',
                'spec'   => 'Luas 60m² – 96m²+ · Pemasangan H-2',
                'cta'    => 'Cek jadwal & ukuran tenda',
                'image'  => asset('images/landing/vvip-ombak-white.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya mau cek jadwal & info Tenda VVIP (Ombak / Benang / Ballroom).'),
            ],
            [
                'num'    => '02',
                'label'  => 'Dekorasi Pelaminan',
                'title'  => 'Pelaminan Modern 6M & 8M',
                'desc'   => 'Pelaminan modern dengan rangkaian bunga segar, chandelier hangat, dan warna kain yang menyatu dengan plafon tenda — jadi spot foto paling cantik sepanjang resepsi.',
                'spec'   => 'Paket All-In Tenda + Decor 6M / 8M',
                'cta'    => 'Cek jadwal & contoh dekor',
                'image'  => asset('images/landing/pelaminan-modern-8m.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya mau cek jadwal & contoh Paket Tenda + Pelaminan 6M / 8M.'),
            ],
            [
                'num'    => '03',
                'label'  => 'Kursi & Area Tamu',
                'title'  => 'Kursi Futura & Tirai Dinding Rapi',
                'desc'   => 'Tamu betah duduk berlama-lama dengan kursi Futura bercover putih bersih, tirai dinding simetris, karpet jalan, plus kipas blower air supaya area tetap sejuk.',
                'spec'   => 'Kursi Futura + Cover · Blower Air · Tirai Dinding',
                'cta'    => 'Tanya stok kursi & perlengkapan',
                'image'  => asset('images/landing/banquet-futura-hall.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya mau tanya kebutuhan kursi Futura, tirai, dan perlengkapan tamu.'),
            ],
            [
                'num'    => '04',
                'label'  => 'Lamaran, Khitanan & Gedung',
                'title'  => 'Hall Prasmanan & Sewa Alat Lepas',
                'desc'   => 'Selain pernikahan, kami siap bantu acara lamaran, khitanan, tasyakuran, instansi, sampai sewa alat satuan untuk gedung & hotel — dari meja prasmanan, panggung, hingga genset.',
                'spec'   => 'Tenda Set 4×6m · Sewa Alat Indoor · Invoice Resmi',
                'cta'    => 'Cek jadwal acara Anda',
                'image'  => asset('images/landing/hall-khitanan-prasmanan.webp'),
                'wa_url' => $makeWaUrl('Halo Admin NK Barokah, saya mau cek jadwal untuk acara Lamaran / Khitanan / Instansi / Sewa Alat.'),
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
            [
                'id'       => 'vip-tirai-hall',
                'src'      => asset('images/landing/vip-tirai-hall.webp'),
                'title'    => 'Tenda VIP Tirai — Hall Champagne & Putih',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Hall Tenda VIP bentang luas dengan serutan plafon champagne-putih, lampu fairy lights, bunga gantung botanical, dan barisan kursi Futura rapi.',
            ],
            [
                'id'       => 'vip-tirai-botanical',
                'src'      => asset('images/landing/vip-tirai-botanical.webp'),
                'title'    => 'Tenda VIP Tirai — Botanical Chandelier',
                'category' => 'tenda',
                'tag'      => 'Tenda & Plafon',
                'caption'  => 'Detail plafon serut Tenda VIP champagne-putih berpusat pada chandelier bunga & dedaunan segar yang memayungi pelaminan minimalis.',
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
