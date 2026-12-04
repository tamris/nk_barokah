<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Addon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);

        // 5 Master Packages Resmi Sesuai Pricelist 2026 NK Barokah
        $packages = [
            [
                'name'        => 'Tenda Set',
                'slug'        => 'tenda-set',
                'base_price'  => 1750000,
                'description' => 'Tenda 4x6m, 20 kursi plastik + cover, 3 meja kotak, dan 1 kipas tempel.',
                'is_active'   => true,
            ],
            [
                'name'        => 'Paket 1',
                'slug'        => 'paket-1',
                'base_price'  => 4500000,
                'description' => 'Tenda 60m² (4x15 / 6x10), 50 kursi Futura + cover, 2 kipas tempel, 4 meja kotak, dan lighting standard.',
                'is_active'   => true,
            ],
            [
                'name'        => 'Paket 2',
                'slug'        => 'paket-2',
                'base_price'  => 7000000,
                'description' => 'Tenda 96m² (6x16 / 8x12), 70 kursi Futura + cover, 1 blower air, 1 kipas tempel, 4 meja kotak, dan lighting standard.',
                'is_active'   => true,
            ],
            [
                'name'        => 'Tenda + Decor 6M',
                'slug'        => 'tenda-decor-6m',
                'base_price'  => 13000000,
                'description' => 'Tenda Max 72m², 70 kursi Futura, blower air, panggung 3x6, set prasmanan + 2 pondokan, dan Dekorasi Pelaminan Modern max 6m lengkap.',
                'is_active'   => true,
            ],
            [
                'name'        => 'Tenda + Decor 8M',
                'slug'        => 'tenda-decor-8m',
                'base_price'  => 16000000,
                'description' => 'Tenda Max 96m², 70 kursi Futura, blower air, panggung 3x8, set prasmanan + 2 pondokan, dan Dekorasi Pelaminan Modern max 8m lengkap.',
                'is_active'   => true,
            ],
            [
                'name'        => 'Custom',
                'slug'        => 'custom-alat-saja',
                'base_price'  => 0,
                'description' => 'Sewa alat pesta lepas untuk venue indoor gedung / hotel tanpa konstruksi tenda terpal.',
                'is_active'   => true,
            ],
        ];

        foreach ($packages as $pkg) {
            Package::updateOrCreate(['slug' => $pkg['slug']], $pkg);
        }

        // 20 Master Add-ons Resmi Sesuai Pricelist 2026 NK Barokah
        $addons = [
            // Kursi & Meja
            [
                'name'       => 'Kursi Plastik + Cover',
                'category'   => 'kursi_meja',
                'unit'       => 'pcs',
                'unit_price' => 10000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Kursi Banquet / Futura + Cover',
                'category'   => 'kursi_meja',
                'unit'       => 'pcs',
                'unit_price' => 15000,
                'is_active'  => true,
            ],
            // Kipas & Pendingin
            [
                'name'       => 'Kipas Tempel',
                'category'   => 'kipas',
                'unit'       => 'unit',
                'unit_price' => 150000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Kipas Stand',
                'category'   => 'kipas',
                'unit'       => 'unit',
                'unit_price' => 250000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Kipas Blower Air',
                'category'   => 'kipas',
                'unit'       => 'unit',
                'unit_price' => 400000,
                'is_active'  => true,
            ],
            // Panggung & Flooring
            [
                'name'       => 'Panggung 4x3',
                'category'   => 'panggung',
                'unit'       => 'unit',
                'unit_price' => 450000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Panggung 6x3',
                'category'   => 'panggung',
                'unit'       => 'unit',
                'unit_price' => 650000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Panggung 8x3',
                'category'   => 'panggung',
                'unit'       => 'unit',
                'unit_price' => 850000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Flooring (15cm & 20cm)',
                'category'   => 'panggung',
                'unit'       => 'meter',
                'unit_price' => 35000,
                'is_active'  => true,
            ],
            // Meja
            [
                'name'       => 'Meja Kotak + Taplak',
                'category'   => 'kursi_meja',
                'unit'       => 'unit',
                'unit_price' => 35000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Meja Bulat + Taplak',
                'category'   => 'kursi_meja',
                'unit'       => 'unit',
                'unit_price' => 60000,
                'is_active'  => true,
            ],
            // Perlengkapan & Dekoratif
            [
                'name'       => 'Karpet Jalan / Venue',
                'category'   => 'panggung',
                'unit'       => 'meter',
                'unit_price' => 10000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Lampu Tambahan',
                'category'   => 'tenda',
                'unit'       => 'pcs',
                'unit_price' => 50000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Cover Dinding Tenda',
                'category'   => 'tenda',
                'unit'       => 'pcs',
                'unit_price' => 30000,
                'is_active'  => true,
            ],
            // Sound System & Genset
            [
                'name'       => 'Sound Biasa + Genset',
                'category'   => 'sound',
                'unit'       => 'hari',
                'unit_price' => 1200000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Sound Band + Genset',
                'category'   => 'sound',
                'unit'       => 'hari',
                'unit_price' => 1700000,
                'is_active'  => true,
            ],
            // Prasmanan & Pondokan
            [
                'name'       => 'Set Prasmanan Lengkap (200 Porsi)',
                'category'   => 'prasmanan',
                'unit'       => 'set',
                'unit_price' => 1300000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Pondokan Gubukan',
                'category'   => 'prasmanan',
                'unit'       => 'pcs',
                'unit_price' => 100000,
                'is_active'  => true,
            ],
            // Tambahan Tenda
            [
                'name'       => 'Tambahan Tenda per Set (Inc. Meja & Kursi)',
                'category'   => 'tenda',
                'unit'       => 'set',
                'unit_price' => 1750000,
                'is_active'  => true,
            ],
            [
                'name'       => 'Tambahan Tenda Polos',
                'category'   => 'tenda',
                'unit'       => 'meter',
                'unit_price' => 55000,
                'is_active'  => true,
            ],
        ];

        foreach ($addons as $addon) {
            Addon::updateOrCreate(['name' => $addon['name']], $addon);
        }

        // BookingSeeder sengaja tidak dipanggil di sini agar db:seed hanya mengisi data master
        // (User, Package, Addon). Jalankan manual jika butuh data dummy booking:
        // php artisan db:seed --class=BookingSeeder
    }
}
