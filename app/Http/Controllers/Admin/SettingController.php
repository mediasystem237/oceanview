<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HotelSetting;
use App\Services\ImageOptimizer;
use App\Support\SiteText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', ['settings' => HotelSetting::current()]);
    }

    public function update(Request $request, ImageOptimizer $images)
    {
        $settings = HotelSetting::current();
        $currentHeroImages = $settings->hero_images ?? [];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'phone_display' => ['nullable', 'string', 'max:30'],
            'phone_secondary' => ['nullable', 'string', 'max:30'],
            'texts' => ['sometimes', 'array:'.implode(',', SiteText::fields())],
            'texts.*' => ['array:fr,en'],
            'texts.*.*' => ['nullable', 'string', 'max:20000'],
            'texts.hero_title.*' => ['nullable', 'string', 'max:150'],
            'texts.about_title.*' => ['nullable', 'string', 'max:150'],
            'texts.hero_subtitle.*' => ['nullable', 'string', 'max:300'],
            'texts.about_subtitle.*' => ['nullable', 'string', 'max:300'],
            'leisure' => ['nullable', 'array'],
            'leisure.*' => ['string', Rule::in(array_keys(config('amenities.leisure')))],
            'new_about_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_about_image' => ['nullable', 'boolean'],
            'email' => ['nullable', 'email', 'max:255'],
            'admin_notification_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'coordinates' => ['nullable', 'string', 'max:50', 'regex:/^-?\d{1,2}(\.\d+)?,\s?-?\d{1,3}(\.\d+)?$/'],
            'map_url' => ['nullable', 'url:https', 'max:500'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'google_maps_embed_url' => ['nullable', 'url', 'max:2000'],
            'services' => ['nullable', 'array'],
            'services.*' => ['string', Rule::in(array_keys(config('amenities.services')))],
            'new_hero_images' => ['nullable', 'array', 'max:10'],
            'new_hero_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_hero_images' => ['nullable', 'array'],
            'remove_hero_images.*' => ['string', Rule::in($currentHeroImages)],
            'cancellation_policy' => ['nullable', 'string', 'max:20000'],
            'house_rules' => ['nullable', 'string', 'max:20000'],
            'payment_instructions' => ['nullable', 'string', 'max:20000'],
            'deposit_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'usd_rate' => ['nullable', 'numeric', 'min:100', 'max:2000'],
        ], [], ['usd_rate' => 'taux du dollar']);

        // The date shown to visitors next to the dollar amounts follows each change of rate.
        $newRate = isset($validated['usd_rate']) ? round((float) $validated['usd_rate'], 4) : null;
        if ($newRate !== ($settings->usd_rate !== null ? round((float) $settings->usd_rate, 4) : null)) {
            $validated['usd_rate_updated_at'] = $newRate ? today() : null;
        }

        foreach (['cancellation_policy', 'house_rules', 'payment_instructions'] as $field) {
            $validated[$field] = $this->cleanRichText($validated[$field] ?? null);
        }
        foreach (SiteText::RICH as $field) {
            if (isset($validated['texts'][$field])) {
                $validated['texts'][$field] = array_map($this->cleanRichText(...), $validated['texts'][$field]);
            }
        }
        $validated['deposit_percentage'] ??= $settings->deposit_percentage ?? 30;

        $toRemove = $validated['remove_hero_images'] ?? [];
        foreach ($toRemove as $path) {
            Storage::disk('public')->delete($path);
        }

        $heroImages = array_values(array_diff($currentHeroImages, $toRemove));
        foreach ($request->file('new_hero_images', []) as $file) {
            $heroImages[] = $images->store($file, 'hero', withThumb: false)['path'];
        }

        $previousAboutImage = $settings->about_image;
        if ($request->hasFile('new_about_image')) {
            $validated['about_image'] = $images->store($request->file('new_about_image'), 'about', withThumb: false)['path'];
        } elseif ($request->boolean('remove_about_image')) {
            $validated['about_image'] = null;
        }

        unset($validated['new_hero_images'], $validated['remove_hero_images'], $validated['new_about_image'], $validated['remove_about_image']);
        $validated['leisure'] = array_values(array_unique($validated['leisure'] ?? []));
        $validated['services'] = array_values(array_unique($validated['services'] ?? []));
        $validated['hero_images'] = $heroImages;

        $settings->update($validated);

        if ($previousAboutImage !== $settings->about_image) {
            $images->delete($previousAboutImage);
        }

        return back()->with('status', 'Paramètres enregistrés.');
    }

    private function cleanRichText(?string $html): ?string
    {
        $clean = filled($html) ? Purifier::clean($html, 'rich_text') : null;

        return filled(strip_tags((string) $clean)) ? $clean : null;
    }
}
