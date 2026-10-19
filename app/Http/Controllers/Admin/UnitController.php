<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnitRequest;
use App\Models\Unit;
use App\Models\UnitPhoto;
use App\Services\ImageOptimizer;
use Mews\Purifier\Facades\Purifier;

class UnitController extends Controller
{
    public function __construct(private ImageOptimizer $images)
    {
    }

    public function index()
    {
        return view('admin.units.index', [
            'units' => Unit::with('photos')->orderBy('type')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.units.create', ['unit' => new Unit()]);
    }

    public function store(UnitRequest $request)
    {
        $unit = new Unit($this->mappedAttributes($request));
        $unit->setTranslation('name', 'fr', $request->string('name_fr'));
        $unit->setTranslation('name', 'en', $request->string('name_en'));
        $unit->setTranslation('description', 'fr', $this->purify($request->input('description_fr')));
        $unit->setTranslation('description', 'en', $this->purify($request->input('description_en')));
        $unit->save();

        $this->storePhotos($unit, $request);

        return redirect()->route('admin.units.index')->with('status', 'Hébergement créé.');
    }

    public function edit(Unit $unit)
    {
        $unit->load('photos');

        return view('admin.units.edit', ['unit' => $unit]);
    }

    public function update(UnitRequest $request, Unit $unit)
    {
        $unit->fill($this->mappedAttributes($request));
        $unit->setTranslation('name', 'fr', $request->string('name_fr'));
        $unit->setTranslation('name', 'en', $request->string('name_en'));
        $unit->setTranslation('description', 'fr', $this->purify($request->input('description_fr')));
        $unit->setTranslation('description', 'en', $this->purify($request->input('description_en')));
        $unit->save();

        if ($request->filled('remove_photos')) {
            $photos = $unit->photos()->whereKey($request->input('remove_photos'))->get();

            foreach ($photos as $photo) {
                $this->images->delete($photo->path, $photo->thumb_path);
                $photo->delete();
            }
        }

        $this->storePhotos($unit, $request);

        return redirect()->route('admin.units.index')->with('status', 'Hébergement mis à jour.');
    }

    public function destroy(Unit $unit)
    {
        if ($unit->bookingRequests()->exists()) {
            return back()->with('error', 'Cet hébergement a un historique de réservations et de paiements : décochez « Visible sur le site » pour le retirer au lieu de le supprimer.');
        }

        foreach ($unit->photos as $photo) {
            $this->images->delete($photo->path, $photo->thumb_path);
        }

        $unit->delete();

        return redirect()->route('admin.units.index')->with('status', 'Hébergement supprimé.');
    }

    private function mappedAttributes(UnitRequest $request): array
    {
        return [
            'type' => $request->string('type'),
            'amenities' => array_values(array_unique($request->input('amenities', []))),
            'capacity' => $request->integer('capacity'),
            'price_per_night' => $request->input('price_per_night'),
            'weekend_price' => $request->input('weekend_price'),
            'min_nights' => $request->integer('min_nights') ?: 1,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function purify(?string $html): string
    {
        return $html ? Purifier::clean($html, 'rich_text') : '';
    }

    private function storePhotos(Unit $unit, UnitRequest $request): void
    {
        if (! $request->hasFile('photos')) {
            return;
        }

        $nextOrder = $unit->photos()->max('sort_order') + 1;

        foreach ($request->file('photos') as $file) {
            $stored = $this->images->store($file, 'units');

            UnitPhoto::create([
                'unit_id' => $unit->id,
                'path' => $stored['path'],
                'thumb_path' => $stored['thumb_path'],
                'sort_order' => $nextOrder++,
            ]);
        }
    }
}
