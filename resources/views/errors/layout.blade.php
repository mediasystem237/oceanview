@php
    $hotelName = config('hotel.name', 'Ocean View Kribi');
    $whatsapp = config('hotel.whatsapp');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') — {{ $hotelName }}</title>
    <link rel="icon" href="{{ asset('images/logo.jpg') }}">
    {{-- Self-contained styles: error pages must render even when assets, the database or the build are unavailable. --}}
    <style>
        :root { --ocean: #17409a; --accent: #0b7f95; --sand: #fbfdff; --ink: #12263f; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
               font-family: Figtree, ui-sans-serif, system-ui, sans-serif; background: var(--sand); color: var(--ink); }
        main { max-width: 520px; text-align: center; }
        img { height: 64px; border-radius: 8px; }
        .code { font-size: 72px; font-weight: 700; color: var(--ocean); line-height: 1; margin: 24px 0 8px; letter-spacing: -2px; }
        h1 { font-size: 22px; margin: 0 0 12px; }
        p { color: #4b5563; line-height: 1.6; margin: 0 0 28px; }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        a.btn { display: inline-block; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; }
        a.primary { background: var(--accent); color: #fff; }
        a.secondary { border: 1px solid #d1d5db; color: var(--ink); }
        a.btn:focus-visible { outline: 3px solid var(--ocean); outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        <a href="{{ url('/') }}"><img src="{{ asset('images/logo.jpg') }}" alt="{{ $hotelName }}"></a>
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="btn primary" href="{{ url('/') }}">{{ __('Retour à l\'accueil') }}</a>
            @if($whatsapp)
                <a class="btn secondary" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('Nous écrire sur WhatsApp') }}</a>
            @endif
        </div>
    </main>
</body>
</html>
