<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('partners')->where('name', 'L-Hybrid')->delete();
    }

    public function down(): void
    {
        $order = (int) DB::table('partners')->max('sort_order');
        DB::table('partners')->insert(['name' => 'L-Hybrid', 'sort_order' => $order + 1, 'created_at' => now(), 'updated_at' => now()]);
    }
};
