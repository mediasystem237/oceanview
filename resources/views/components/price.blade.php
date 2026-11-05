@props(['amount', 'suffix' => null, 'secondaryClass' => 'text-xs text-base-content/60'])

{{-- FCFA amount, with the equivalent in the visitor's currency underneath (EUR exact, USD indicative). --}}
@php $secondary = \App\Support\Currency::secondary($amount !== null ? (float) $amount : null); @endphp
<span {{ $attributes }}>{{ \App\Support\Currency::format((float) $amount, 'XAF') }}@if($suffix) <span class="font-normal text-sm text-base-content/70">{{ $suffix }}</span>@endif</span>
@if($secondary)
    <span class="block {{ $secondaryClass }}" title="{{ \App\Support\Currency::note() }}">{{ $secondary }}{{ $suffix ? ' '.$suffix : '' }}</span>
@endif
