<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Tutorial;
use Illuminate\Http\Request;

class HelpController extends Controller
{
    public function __invoke(Request $request)
    {
        $tutorial = new Tutorial($request->user());

        return view('admin.help', [
            'today' => $tutorial->today(),
            'week' => $tutorial->week(),
            'firstSteps' => $tutorial->firstSteps(),
            'team' => $request->user()->isManager() ? Tutorial::team() : null,
        ]);
    }
}
