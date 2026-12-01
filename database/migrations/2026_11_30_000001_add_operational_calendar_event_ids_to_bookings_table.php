<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('google_calendar_setup_event_id')->nullable()->after('google_calendar_event_id');
            $table->string('google_calendar_teardown_event_id')->nullable()->after('google_calendar_setup_event_id');
            $table->string('google_calendar_survey_event_id')->nullable()->after('google_calendar_teardown_event_id');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'google_calendar_setup_event_id',
                'google_calendar_teardown_event_id',
                'google_calendar_survey_event_id',
            ]);
        });
    }
};
