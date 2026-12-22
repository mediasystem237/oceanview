<?php

namespace App\Http\Controllers;

use App\Models\GalleryPhoto;

class GalleryController extends Controller
{
    public function index()
    {
        $photos = GalleryPhoto::ordered()->get();

        return view('gallery', [
            'photos' => $photos,
            // Only offer filters that lead to at least one photo.
            'categories' => array_intersect_key(GalleryPhoto::categories(), $photos->pluck('category', 'category')->all()),
        ]);
    }
}
