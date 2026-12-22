<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Support\PublicImage;

class AboutController extends Controller
{
    public function index()
    {
        return view('about', [
            'heroImage' => PublicImage::url(config('hotel.about_image') ?: config('hotel.default_about_image')),
            'partners' => Partner::where('is_active', true)->ordered()->get(),
        ]);
    }
}
