<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            if (!Schema::hasColumn('packages', 'is_public')) {
                $table->boolean('is_public')->default(true)->after('is_active')->index();
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'is_custom_package')) {
                $table->boolean('is_custom_package')->default(false)->after('package_price');
            }
            if (!Schema::hasColumn('bookings', 'custom_package_details')) {
                $table->text('custom_package_details')->nullable()->after('is_custom_package');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('bookings', 'custom_package_details') ? 'custom_package_details' : null,
                Schema::hasColumn('bookings', 'is_custom_package') ? 'is_custom_package' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('packages', function (Blueprint $table) {
            if (Schema::hasColumn('packages', 'is_public')) {
                $table->dropColumn('is_public');
            }
        });
    }
};
