<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->string('locale', 5)->default('fr')->after('source');
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->text('payment_instructions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn('payment_instructions');
        });

        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
