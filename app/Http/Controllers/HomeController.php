<?php

namespace App\Http\Controllers;

use App\Models\Unit;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'units' => Unit::where('is_active', true)->orderBy('type')->limit(3)->get(),
        ]);
    }
}
