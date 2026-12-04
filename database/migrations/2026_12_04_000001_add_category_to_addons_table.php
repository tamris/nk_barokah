<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('addons', 'category')) {
            Schema::table('addons', function (Blueprint $table) {
                $table->string('category', 40)->default('tenda')->after('name');
            });

            // Backfill existing add-ons intelligently based on their names
            $rows = DB::table('addons')->select('id', 'name')->get();
            foreach ($rows as $row) {
                $n = mb_strtolower((string) $row->name);
                $cat = 'tenda';

                if (str_contains($n, 'tambahan tenda') || str_contains($n, 'cover dinding') || str_contains($n, 'lampu')) {
                    $cat = 'tenda';
                } elseif (str_contains($n, 'sound') || str_contains($n, 'genset')) {
                    $cat = 'sound';
                } elseif (str_contains($n, 'prasmanan') || str_contains($n, 'pondokan')) {
                    $cat = 'prasmanan';
                } elseif (str_contains($n, 'panggung') || str_contains($n, 'flooring') || str_contains($n, 'karpet')) {
                    $cat = 'panggung';
                } elseif (str_contains($n, 'kipas') || str_contains($n, 'blower') || str_contains($n, 'ac ') || str_contains($n, 'pendingin')) {
                    $cat = 'kipas';
                } elseif (str_contains($n, 'kursi') || str_contains($n, 'meja')) {
                    $cat = 'kursi_meja';
                }

                DB::table('addons')->where('id', $row->id)->update(['category' => $cat]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('addons', 'category')) {
            Schema::table('addons', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
