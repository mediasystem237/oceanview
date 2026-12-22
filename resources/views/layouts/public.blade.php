<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="oceanview">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $pageTitle = $title ? $title.' — '.config('hotel.name') : config('hotel.name').' — '.__("Résidence hôtelière à Kribi");
            $pageDescription = $description ?? __("Ocean View Kribi, résidence hôtelière à Kribi, Cameroun : appartements et chambres meublés, restaurant, bar et piscine. Réservation en ligne.");
            $pageImage = $image ?? asset('images/gallery/gallery-09.jpg');
        @endphp

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="alternate" hreflang="fr" href="{{ url()->current() }}?lang=fr">
        <link rel="alternate" hreflang="en" href="{{ url()->current() }}?lang=en">
        <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'fr_FR' }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('hotel.name') }}">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ $pageImage }}">
        <meta name="twitter:card" content="summary_large_image">

        <x-favicon />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- Built in a raw PHP block: in template text Blade compiles the JSON-LD context key as its "context" directive. --}}
        @php
            $structuredData = [
                '@context' => 'https://schema.org',
                '@type' => 'Hotel',
                'name' => config('hotel.name'),
                'image' => $pageImage,
                'url' => route('home'),
                'telephone' => config('hotel.phone_display'),
                'email' => config('hotel.email'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => 'Kribi',
                    'addressCountry' => 'CM',
                ],
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    </head>
    <body class="font-sans antialiased bg-base-100 text-base-content min-h-screen flex flex-col">
        <div class="drawer">
            <input id="main-drawer" type="checkbox" class="drawer-toggle" />

            <div class="drawer-content flex flex-col min-h-screen">
                <div class="navbar bg-base-100 border-b border-base-300 px-4 lg:px-8">
                    <div class="navbar-start">
                        <label for="main-drawer" class="btn btn-ghost lg:hidden" aria-label="{{ __('Ouvrir le menu') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </label>

                        <a href="{{ route('home') }}" class="flex items-center gap-2 ms-1">
                            <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('hotel.name') }}" class="h-10 w-auto rounded">
                            <span class="hidden sm:inline font-semibold text-lg text-primary">{{ config('hotel.name') }}</span>
                        </a>
                    </div>

                    <div class="navbar-center hidden lg:flex">
                        <ul class="menu menu-horizontal gap-1 px-1">
                            <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'font-semibold text-primary' : '' }}">{{ __('Accueil') }}</a></li>
                            <li><a href="{{ route('units.index') }}" class="{{ request()->routeIs('units.*') ? 'font-semibold text-primary' : '' }}">{{ __('Hébergements') }}</a></li>
                            <li><a href="{{ route('gallery') }}" class="{{ request()->routeIs('gallery') ? 'font-semibold text-primary' : '' }}">{{ __('Galerie') }}</a></li>
                            <li><a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'font-semibold text-primary' : '' }}">{{ __('À propos') }}</a></li>
                            <li><a href="{{ route('contact.create') }}" class="{{ request()->routeIs('contact.*') ? 'font-semibold text-primary' : '' }}">Contact</a></li>
                        </ul>
                    </div>

                    <div class="navbar-end gap-2">
                        <x-currency-switcher class="hidden md:inline-flex" />
                        <x-language-switcher />
                        <a href="{{ route('units.index') }}" class="btn btn-accent btn-sm sm:btn-md">{{ __('Réserver') }}</a>
                    </div>
                </div>

                <main class="flex-1">
                    {{ $slot }}
                </main>

                @if($currencyNote = \App\Support\Currency::note())
                    <p class="max-w-7xl mx-auto px-6 pt-8 text-xs text-base-content/60" role="note">{{ $currencyNote }}</p>
                @endif

                {{-- A page may dock a full-width band against the footer: no gap then --}}
                @php $docked = isset($beforeFooter) && $beforeFooter->isNotEmpty(); @endphp
                @if($docked)
                    {{ $beforeFooter }}
                @endif

                <footer class="bg-neutral text-neutral-content {{ $docked ? '' : 'mt-16' }}">
                    <div class="max-w-7xl mx-auto px-6 py-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('hotel.name') }}" class="h-10 w-auto rounded">
                                <span class="font-semibold text-lg">{{ config('hotel.name') }}</span>
                            </div>
                            <p class="text-sm opacity-80">{{ config('hotel.tagline') }}</p>
                        </div>

                        <div>
                            <h3 class="footer-title opacity-100 font-semibold mb-2">{{ __('Navigation') }}</h3>
                            <ul class="space-y-1 text-sm">
                                <li><a href="{{ route('units.index') }}" class="link link-hover">{{ __('Hébergements') }}</a></li>
                                <li><a href="{{ route('gallery') }}" class="link link-hover">{{ __('Galerie') }}</a></li>
                                <li><a href="{{ route('about') }}" class="link link-hover">{{ __('À propos') }}</a></li>
                                <li><a href="{{ route('contact.create') }}" class="link link-hover">Contact</a></li>
                                <li><a href="{{ route('guest.lookup') }}" class="link link-hover">{{ __('Gérer ma réservation') }}</a></li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="footer-title opacity-100 font-semibold mb-2">Contact</h3>
                            <ul class="space-y-1 text-sm">
                                <li>{{ config('hotel.address') }}</li>
                                <li>{{ config('hotel.phone_display') }}</li>
                                @if(config('hotel.phone_secondary'))
                                    <li>{{ config('hotel.phone_secondary') }}</li>
                                @endif
                                <li>{{ config('hotel.email') }}</li>
                            </ul>
                        </div>

                        <div>
                            <h3 class="footer-title opacity-100 font-semibold mb-2">{{ __('Nous suivre') }}</h3>
                            <div class="flex items-center gap-3">
                                <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-circle btn-sm btn-outline" aria-label="WhatsApp">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor"><path d="M12.04 2c-5.52 0-10 4.48-10 10 0 1.77.46 3.45 1.26 4.9L2 22l5.25-1.38a9.96 9.96 0 0 0 4.79 1.22h.01c5.52 0 10-4.48 10-10s-4.49-9.84-10.01-9.84Zm0 18.17h-.01a8.17 8.17 0 0 1-4.17-1.14l-.3-.18-3.12.82.83-3.04-.2-.31a8.15 8.15 0 0 1-1.26-4.32c0-4.52 3.68-8.2 8.2-8.2 2.19 0 4.25.86 5.8 2.41a8.14 8.14 0 0 1 2.4 5.8c0 4.52-3.68 8.16-8.17 8.16Zm4.48-6.12c-.25-.12-1.46-.72-1.68-.8-.23-.08-.39-.12-.56.12-.17.25-.64.8-.78.96-.14.17-.29.19-.53.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.15-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.42h-.48c-.17 0-.43.06-.65.31-.23.25-.86.84-.86 2.04s.88 2.37 1 2.53c.12.17 1.74 2.66 4.22 3.73.59.25 1.05.4 1.41.52.59.19 1.13.16 1.55.1.47-.07 1.46-.6 1.67-1.18.2-.58.2-1.08.14-1.18-.06-.1-.23-.16-.48-.28Z"/></svg>
                                </a>
                                @if(config('hotel.instagram_url'))
                                    <a href="{{ config('hotel.instagram_url') }}" target="_blank" rel="noopener" class="btn btn-circle btn-sm btn-outline" aria-label="Instagram">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor"><path d="M12 2.2c3.2 0 3.58.01 4.85.07 1.17.05 1.97.24 2.43.4.56.21.97.47 1.4.9.43.43.69.84.9 1.4.17.46.35 1.26.4 2.43.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.24 1.97-.4 2.43-.21.56-.47.97-.9 1.4-.43.43-.84.69-1.4.9-.46.17-1.26.35-2.43.4-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.97-.24-2.43-.4-.56-.21-.97-.47-1.4-.9-.43-.43-.69-.84-.9-1.4-.17-.46-.35-1.26-.4-2.43-.06-1.27-.07-1.65-.07-4.85s.01-3.58.07-4.85c.05-1.17.24-1.97.4-2.43.21-.56.47-.97.9-1.4.43-.43.84-.69 1.4-.9.46-.17 1.26-.35 2.43-.4C8.42 2.21 8.8 2.2 12 2.2Zm0 1.8c-3.14 0-3.5.01-4.74.07-.96.04-1.48.2-1.83.34-.46.18-.79.39-1.13.74-.35.34-.56.67-.74 1.13-.14.35-.3.87-.34 1.83-.06 1.24-.07 1.6-.07 4.74s.01 3.5.07 4.74c.04.96.2 1.48.34 1.83.18.46.39.79.74 1.13.34.35.67.56 1.13.74.35.14.87.3 1.83.34 1.24.06 1.6.07 4.74.07s3.5-.01 4.74-.07c.96-.04 1.48-.2 1.83-.34.46-.18.79-.39 1.13-.74.35-.34.56-.67.74-1.13.14-.35.3-.87.34-1.83.06-1.24.07-1.6.07-4.74s-.01-3.5-.07-4.74c-.04-.96-.2-1.48-.34-1.83-.18-.46-.39-.79-.74-1.13a3.07 3.07 0 0 0-1.13-.74c-.35-.14-.87-.3-1.83-.34-1.24-.06-1.6-.07-4.74-.07Zm0 4.08a3.92 3.92 0 1 1 0 7.84 3.92 3.92 0 0 1 0-7.84Zm0 1.8a2.12 2.12 0 1 0 0 4.24 2.12 2.12 0 0 0 0-4.24Zm4.98-1.99a.92.92 0 1 1-1.84 0 .92.92 0 0 1 1.84 0Z"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-white/10 py-4 text-center text-xs opacity-70">
                        &copy; {{ now()->year }} {{ config('hotel.name') }} — <a href="{{ route('legal') }}" class="link link-hover">{{ __('Mentions légales et confidentialité') }}</a> — {{ __('Site conçu par Media System') }}
                    </div>
                </footer>
            </div>

            <div class="drawer-side z-50">
                <label for="main-drawer" aria-label="{{ __('Fermer le menu') }}" class="drawer-overlay"></label>
                <ul class="menu bg-base-100 min-h-full w-72 p-4 gap-1">
                    <li><a href="{{ route('home') }}">{{ __('Accueil') }}</a></li>
                    <li><a href="{{ route('units.index') }}">{{ __('Hébergements') }}</a></li>
                    <li><a href="{{ route('gallery') }}">{{ __('Galerie') }}</a></li>
                    <li><a href="{{ route('about') }}">{{ __('À propos') }}</a></li>
                    <li><a href="{{ route('contact.create') }}">{{ __('Contact') }}</a></li>
                    <li class="mt-4"><x-language-switcher class="justify-start" /></li>
                    <li class="mt-2"><x-currency-switcher class="justify-start" /></li>
                </ul>
            </div>
        </div>
    </body>
</html>
