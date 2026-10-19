@php
    $locales = ['fr' => 'FR', 'en' => 'EN'];
    $current = app()->getLocale();
@endphp

<div {{ $attributes->merge(['class' => 'join']) }} role="group" aria-label="{{ __('Langue') }}">
    @foreach($locales as $code => $label)
        <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
           hreflang="{{ $code }}"
           lang="{{ $code }}"
           @if($code === $current) aria-current="true" @endif
           class="join-item btn btn-xs {{ $code === $current ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
    @endforeach
</div>
