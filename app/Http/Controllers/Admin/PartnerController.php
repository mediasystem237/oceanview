<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\ImageOptimizer;
use App\Support\PublicImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerController extends Controller
{
    private const LOGO_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public function index()
    {
        return view('admin.partners.index', ['partners' => Partner::ordered()->get()]);
    }

    public function store(Request $request, ImageOptimizer $images)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'logo' => self::LOGO_RULES,
        ], [], ['name' => 'nom', 'url' => 'site web']);

        Partner::create([
            'name' => $validated['name'],
            'url' => $validated['url'] ?? null,
            'logo_path' => $request->hasFile('logo') ? $images->store($request->file('logo'), 'partners', withThumb: false)['path'] : null,
            'sort_order' => (int) Partner::max('sort_order') + 1,
        ]);

        return back()->with('status', 'Partenaire ajouté.');
    }

    /** One form for the whole list: the order of the submitted partners is their new display order. */
    public function update(Request $request, ImageOptimizer $images)
    {
        $validated = $request->validate([
            'partners' => ['required', 'array'],
            'partners.*.name' => ['required', 'string', 'max:100'],
            'partners.*.url' => ['nullable', 'url:http,https', 'max:255'],
            'partners.*.is_active' => ['nullable', 'boolean'],
            'partners.*.logo' => self::LOGO_RULES,
            'remove' => ['nullable', 'array'],
            'remove.*' => ['integer'],
        ], [], ['partners.*.name' => 'nom', 'partners.*.url' => 'site web', 'partners.*.logo' => 'logo']);

        $removed = Partner::whereKey($validated['remove'] ?? [])->get();
        $partners = Partner::whereKey(array_keys($validated['partners']))->get()->keyBy('id');
        $obsolete = $removed->pluck('logo_path')->all();

        DB::transaction(function () use ($request, $validated, $images, $removed, $partners, &$obsolete) {
            Partner::whereKey($removed->modelKeys())->delete();

            // Raw input keys: validated() does not promise to keep the submitted order.
            foreach (array_keys($request->input('partners')) as $position => $id) {
                if ($removed->contains($id) || ! $partners->has($id)) {
                    continue;
                }
                $partner = $partners[$id];
                $partner->fill([
                    'name' => $validated['partners'][$id]['name'],
                    'url' => $validated['partners'][$id]['url'] ?? null,
                    'is_active' => (bool) ($validated['partners'][$id]['is_active'] ?? false),
                    'sort_order' => $position + 1,
                ]);
                if ($logo = $request->file("partners.$id.logo")) {
                    $obsolete[] = $partner->logo_path;
                    $partner->logo_path = $images->store($logo, 'partners', withThumb: false)['path'];
                }
                $partner->save();
            }
        });

        $images->delete(...PublicImage::deletable(...$obsolete));

        return back()->with('status', 'Partenaires enregistrés.');
    }
}
