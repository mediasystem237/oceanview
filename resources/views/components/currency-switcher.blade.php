{{-- Display currency for foreign visitors; payments stay in FCFA. --}}
@php
    $currencies = \App\Support\Currency::available();
    $current = \App\Support\Currency::selected();
    $labels = ['XAF' => 'FCFA', 'EUR' => '€ EUR', 'USD' => '$ USD'];
@endphp
@if(count($currencies) > 1)
    <div {{ $attributes->merge(['class' => 'join']) }} role="group" aria-label="{{ __('Devise d\'affichage') }}">
        @foreach($currencies as $code)
            <a href="{{ request()->fullUrlWithQuery(['devise' => $code]) }}"
               @if($code === $current) aria-current="true" @endif
               rel="nofollow"
               class="join-item btn btn-xs {{ $code === $current ? 'btn-primary' : 'btn-ghost' }}">{{ $labels[$code] }}</a>
        @endforeach
    </div>
@endif
