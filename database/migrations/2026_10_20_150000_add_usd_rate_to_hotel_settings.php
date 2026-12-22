<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            // FCFA for 1 US dollar, entered by the manager (the euro has a fixed parity).
            $table->decimal('usd_rate', 10, 4)->nullable();
            $table->date('usd_rate_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn(['usd_rate', 'usd_rate_updated_at']);
        });
    }
};
