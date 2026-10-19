@php
    $policies = array_filter([
        __("Conditions d'annulation") => config('hotel.cancellation_policy'),
        __('Règlement intérieur') => config('hotel.house_rules'),
    ]);
@endphp

@if($policies)
    <div {{ $attributes->merge(['class' => 'space-y-2']) }}>
        @foreach($policies as $title => $html)
            <div class="collapse collapse-arrow bg-base-100 border border-base-300">
                <input type="checkbox" aria-label="{{ __('Afficher') }} : {{ $title }}">
                <div class="collapse-title font-medium">{{ $title }}</div>
                <div class="collapse-content prose prose-sm max-w-none">
                    {!! $html !!}
                </div>
            </div>
        @endforeach
    </div>
@endif
