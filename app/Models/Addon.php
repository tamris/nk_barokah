<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Addon extends Model
{
    public const CATEGORIES = [
        'kursi_meja' => 'Kursi & Meja',
        'kipas'      => 'Kipas & Pendingin',
        'panggung'   => 'Panggung & Lantai',
        'sound'      => 'Sound & Genset',
        'prasmanan'  => 'Prasmanan',
        'tenda'      => 'Tenda & Lampu',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'is_active'  => 'boolean',
    ];

    public function bookingAddons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public static function inferCategoryFromName(?string $name): string
    {
        $n = mb_strtolower((string) $name);

        if (str_contains($n, 'tambahan tenda') || str_contains($n, 'cover dinding') || str_contains($n, 'lampu')) {
            return 'tenda';
        }
        if (str_contains($n, 'sound') || str_contains($n, 'genset')) {
            return 'sound';
        }
        if (str_contains($n, 'prasmanan') || str_contains($n, 'pondokan')) {
            return 'prasmanan';
        }
        if (str_contains($n, 'panggung') || str_contains($n, 'flooring') || str_contains($n, 'karpet')) {
            return 'panggung';
        }
        if (str_contains($n, 'kipas') || str_contains($n, 'blower') || str_contains($n, 'ac ') || str_contains($n, 'pendingin')) {
            return 'kipas';
        }
        if (str_contains($n, 'kursi') || str_contains($n, 'meja')) {
            return 'kursi_meja';
        }

        return 'tenda';
    }
}
