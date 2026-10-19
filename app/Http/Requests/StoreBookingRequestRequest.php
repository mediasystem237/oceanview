<?php

namespace App\Http\Requests;

use App\Models\Unit;
use App\Services\PricingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $policies = filled(config('hotel.cancellation_policy')) || filled(config('hotel.house_rules'))
            ? ['accept_policies' => ['accepted']]
            : [];

        return $policies + [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['nullable', 'string', 'max:2000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'website.prohibited' => __('Requête invalide.'),
            'accept_policies.accepted' => __("Merci d'accepter les conditions d'annulation et le règlement intérieur."),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $unit = Unit::find($this->input('unit_id'));

            if (! $unit || ! $unit->is_active) {
                $validator->errors()->add('unit_id', __("Cet hébergement n'est plus disponible."));

                return;
            }

            if ($this->filled('guests') && $this->input('guests') > $unit->capacity) {
                $validator->errors()->add('guests', __('Cet hébergement accueille au maximum :count personne(s).', ['count' => $unit->capacity]));
            }

            if ($this->filled('check_in') && $this->filled('check_out')
                && ! $validator->errors()->has('check_in')
                && ! $validator->errors()->has('check_out')
                && ! $unit->isAvailable($this->input('check_in'), $this->input('check_out'))) {
                $validator->errors()->add('check_in', __('Ces dates ne sont plus disponibles pour cet hébergement.'));
            }

            if ($this->filled('check_in') && $this->filled('check_out')
                && ! $validator->errors()->has('check_in')
                && ! $validator->errors()->has('check_out')) {
                $quote = app(PricingService::class)->quote($unit, $this->input('check_in'), $this->input('check_out'));
                if (! $quote['meets_min_nights']) {
                    $validator->errors()->add('check_out', __('Pour ces dates, le séjour minimum est de :count nuit(s).', ['count' => $quote['min_nights']]));
                }
            }
        });
    }
}
