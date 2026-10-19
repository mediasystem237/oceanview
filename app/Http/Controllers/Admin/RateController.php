<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HotelSetting;
use App\Models\RatePeriod;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RateController extends Controller
{
    public function index()
    {
        return view('admin.rates.index', [
            'units' => Unit::orderBy('type')->orderBy('id')->get(),
            'periods' => RatePeriod::with('unit')->orderByDesc('is_active')->orderBy('start_date')->get(),
            'settings' => HotelSetting::current(),
        ]);
    }

    public function create()
    {
        return view('admin.rates.form', [
            'period' => new RatePeriod(['mode' => RatePeriod::MODE_PERCENT, 'is_active' => true]),
            'units' => Unit::orderBy('type')->get(),
        ]);
    }

    public function store(Request $request)
    {
        RatePeriod::create($this->validatePeriod($request));

        return redirect()->route('admin.rates.index')->with('status', 'Période tarifaire créée.');
    }

    public function edit(RatePeriod $ratePeriod)
    {
        return view('admin.rates.form', [
            'period' => $ratePeriod,
            'units' => Unit::orderBy('type')->get(),
        ]);
    }

    public function update(Request $request, RatePeriod $ratePeriod)
    {
        $ratePeriod->update($this->validatePeriod($request));

        return redirect()->route('admin.rates.index')->with('status', 'Période tarifaire mise à jour.');
    }

    public function destroy(RatePeriod $ratePeriod)
    {
        $ratePeriod->delete();

        return redirect()->route('admin.rates.index')->with('status', 'Période tarifaire supprimée. Les réservations existantes gardent leur prix.');
    }

    public function updateLongStay(Request $request)
    {
        $validated = $request->validate([
            'long_stay_nights' => ['required', 'integer', 'min:2', 'max:365'],
            'long_stay_discount' => ['required', 'integer', 'min:0', 'max:90'],
            'monthly_stay_nights' => ['required', 'integer', 'min:2', 'max:365', 'gt:long_stay_nights'],
            'monthly_stay_discount' => ['required', 'integer', 'min:0', 'max:90'],
        ], [
            'monthly_stay_nights.gt' => 'Le seuil « mois » doit être supérieur au seuil « semaine ».',
        ]);

        HotelSetting::current()->update($validated);

        return back()->with('status', 'Remises longs séjours enregistrées.');
    }

    private function validatePeriod(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'mode' => ['required', Rule::in([RatePeriod::MODE_PERCENT, RatePeriod::MODE_FIXED])],
            'value' => ['required', 'numeric', $request->input('mode') === RatePeriod::MODE_FIXED ? 'min:0' : 'between:-90,500'],
            'min_nights' => ['nullable', 'integer', 'min:1', 'max:60'],
            'is_active' => ['boolean'],
        ], [
            'end_date.after_or_equal' => 'La dernière nuit doit être identique ou postérieure à la première.',
        ]);

        if ($validated['mode'] === RatePeriod::MODE_FIXED && empty($validated['unit_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'unit_id' => 'Un prix fixe doit viser un hébergement précis (les hébergements n\'ont pas le même tarif).',
            ]);
        }

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
