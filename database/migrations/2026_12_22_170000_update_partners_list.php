<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const REMOVED = ['Spectra', 'Xanadou Lounge'];

    private const ADDED = [
        'Orange Cameroun' => ['orange.png', null],
        'Chrono Service BTP' => ['chrono-service-btp.png', 'https://chronoservicebtp.com/'],
        'Union Européenne' => ['union-europeenne.png', null],
    ];

    /** Logos found afterwards for partners already in the list. */
    private const LOGOS = [
        'Casino' => 'casino.png',
        'Carrefour Market' => 'carrefour-market.png',
    ];

    public function up(): void
    {
        DB::table('partners')->whereIn('name', self::REMOVED)->delete();

        // Never replace a logo the manager uploaded.
        foreach (self::LOGOS as $name => $logo) {
            DB::table('partners')->where('name', $name)->whereNull('logo_path')
                ->update(['logo_path' => 'images/partners/'.$logo, 'updated_at' => now()]);
        }

        $order = (int) DB::table('partners')->max('sort_order');
        foreach (self::ADDED as $name => [$logo, $url]) {
            // Skip a partner the manager already added by hand.
            if (DB::table('partners')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('partners')->insert([
                'name' => $name,
                'logo_path' => 'images/partners/'.$logo,
                'url' => $url,
                'sort_order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('partners')->whereIn('name', array_keys(self::ADDED))->delete();
    }
};
