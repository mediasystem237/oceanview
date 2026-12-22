<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the filters the extranet and the availability checks actually use. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            // Availability: "does this unit have a blocking stay overlapping these dates?"
            $table->index(['unit_id', 'status', 'check_in', 'check_out'], 'booking_requests_availability_index');
            // Dashboard, bell and lists: arrivals / departures of the day, counts per status.
            $table->index(['status', 'check_in'], 'booking_requests_status_check_in_index');
            $table->index(['status', 'check_out'], 'booking_requests_status_check_out_index');
            $table->index('created_at', 'booking_requests_created_at_index');
        });

        Schema::table('blocked_dates', function (Blueprint $table) {
            $table->index(['unit_id', 'start_date', 'end_date'], 'blocked_dates_unit_period_index');
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropIndex('booking_requests_availability_index');
            $table->dropIndex('booking_requests_status_check_in_index');
            $table->dropIndex('booking_requests_status_check_out_index');
            $table->dropIndex('booking_requests_created_at_index');
        });

        Schema::table('blocked_dates', function (Blueprint $table) {
            $table->dropIndex('blocked_dates_unit_period_index');
        });
    }
};
