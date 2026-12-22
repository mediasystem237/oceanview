<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LOGO = 'images/partners/golf-yaounde.png';

    public function up(): void
    {
        // Never replace a logo the manager uploaded.
        DB::table('partners')->where('name', 'Golf Club de Yaoundé')->whereNull('logo_path')
            ->update(['logo_path' => self::LOGO, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('partners')->where('logo_path', self::LOGO)->update(['logo_path' => null]);
    }
};
