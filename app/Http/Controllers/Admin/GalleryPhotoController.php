<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryPhoto;
use App\Services\ImageOptimizer;
use App\Support\PublicImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GalleryPhotoController extends Controller
{
    public function index()
    {
        return view('admin.gallery.index', [
            'photos' => GalleryPhoto::ordered()->get(),
            'categories' => GalleryPhoto::categories(),
        ]);
    }

    public function store(Request $request, ImageOptimizer $images)
    {
        $validated = $request->validate([
            'new_photos' => ['required', 'array', 'max:20'],
            'new_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:20480'],
            'new_category' => ['nullable', Rule::in(array_keys(config('hotel.gallery_categories')))],
        ], [], ['new_photos' => 'fichiers', 'new_photos.*' => 'fichier', 'new_category' => 'catégorie']);

        $order = (int) GalleryPhoto::max('sort_order');
        foreach ($request->file('new_photos') as $file) {
            GalleryPhoto::create([
                // Videos are kept as sent; photos are resized and get a thumbnail.
                ...(str_starts_with((string) $file->getMimeType(), 'video/')
                    ? ['path' => $file->store('gallery', 'public'), 'thumb_path' => null]
                    : $images->store($file, 'gallery')),
                'category' => $validated['new_category'] ?? null,
                'sort_order' => ++$order,
            ]);
        }

        return back()->with('status', count($validated['new_photos']).' fichier(s) ajouté(s) à la galerie.');
    }

    /** One form for the whole gallery: the order of the submitted photos is their new display order. */
    public function update(Request $request, ImageOptimizer $images)
    {
        $validated = $request->validate([
            'photos' => ['required', 'array'],
            'photos.*.category' => ['nullable', Rule::in(array_keys(config('hotel.gallery_categories')))],
            'photos.*.caption' => ['nullable', 'string', 'max:150'],
            'photos.*.caption_en' => ['nullable', 'string', 'max:150'],
            'remove' => ['nullable', 'array'],
            'remove.*' => ['integer'],
        ], [], ['photos.*.category' => 'catégorie', 'photos.*.caption' => 'légende', 'photos.*.caption_en' => 'légende en anglais']);

        $removed = GalleryPhoto::whereKey($validated['remove'] ?? [])->get();
        $photos = GalleryPhoto::whereKey(array_keys($validated['photos']))->get()->keyBy('id');

        DB::transaction(function () use ($request, $validated, $removed, $photos) {
            GalleryPhoto::whereKey($removed->modelKeys())->delete();

            // Raw input keys: validated() does not promise to keep the submitted order.
            foreach (array_keys($request->input('photos')) as $position => $id) {
                if ($removed->contains($id) || ! $photos->has($id)) {
                    continue;
                }
                $photos[$id]->update([
                    'category' => $validated['photos'][$id]['category'] ?? null,
                    'caption' => $validated['photos'][$id]['caption'] ?? null,
                    'caption_en' => $validated['photos'][$id]['caption_en'] ?? null,
                    'sort_order' => $position + 1,
                ]);
            }
        });

        // Files go last: a failed save must not leave photos without their image.
        foreach ($removed as $photo) {
            $images->delete(...PublicImage::deletable($photo->path, $photo->thumb_path));
        }

        return back()->with('status', $removed->isEmpty()
            ? 'Galerie enregistrée.'
            : 'Galerie enregistrée, '.$removed->count().' photo(s) supprimée(s).');
    }
}
