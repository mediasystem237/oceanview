<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->decimal('weekend_price', 12, 2)->nullable()->after('price_per_night');
            $table->unsignedTinyInteger('min_nights')->default(1)->after('weekend_price');
        });

        Schema::create('rate_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('unit_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('mode');
            $table->decimal('value', 12, 2);
            $table->unsignedTinyInteger('min_nights')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('long_stay_nights')->default(7);
            $table->unsignedTinyInteger('long_stay_discount')->default(0);
            $table->unsignedSmallInteger('monthly_stay_nights')->default(28);
            $table->unsignedTinyInteger('monthly_stay_discount')->default(0);
        });

        Schema::table('booking_requests', function (Blueprint $table) {
            $table->json('price_breakdown')->nullable()->after('deposit_amount');
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropColumn('price_breakdown');
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn(['long_stay_nights', 'long_stay_discount', 'monthly_stay_nights', 'monthly_stay_discount']);
        });

        Schema::dropIfExists('rate_periods');

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['weekend_price', 'min_nights']);
        });
    }
};
