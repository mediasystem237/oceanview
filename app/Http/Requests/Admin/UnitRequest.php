<?php

namespace App\Http\Requests\Admin;

use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Unit::types())],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', Rule::in(Unit::amenityKeys())],
            'name_fr' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'description_fr' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'price_per_night' => ['nullable', 'numeric', 'min:0'],
            'weekend_price' => ['nullable', 'numeric', 'min:0'],
            'min_nights' => ['nullable', 'integer', 'min:1', 'max:60'],
            'is_active' => ['boolean'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer', 'exists:unit_photos,id'],
        ];
    }
}
