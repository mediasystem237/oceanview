<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $staticUrls = [
            ['url' => route('home'), 'priority' => '1.0'],
            ['url' => route('units.index'), 'priority' => '0.9'],
            ['url' => route('gallery'), 'priority' => '0.5'],
            ['url' => route('about'), 'priority' => '0.5'],
            ['url' => route('contact.create'), 'priority' => '0.5'],
            ['url' => route('legal'), 'priority' => '0.2'],
        ];

        $unitUrls = Unit::where('is_active', true)->get()->map(fn (Unit $unit) => [
            'url' => route('units.show', $unit),
            'priority' => '0.8',
            'lastmod' => $unit->updated_at->toAtomString(),
        ]);

        $urls = collect($staticUrls)->concat($unitUrls);

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }
}
