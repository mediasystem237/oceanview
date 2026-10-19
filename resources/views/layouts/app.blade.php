<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="oceanview">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Extranet — {{ config('hotel.name') }}</title>
        <link rel="icon" href="{{ asset('images/logo.jpg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-base-200 min-h-screen">
        @php
            $user = auth()->user();
            $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
        @endphp

        <div class="drawer">
            <input id="admin-drawer" type="checkbox" class="drawer-toggle" />

            <div class="drawer-content flex flex-col min-h-screen">
                <header class="sticky top-0 z-40 bg-primary text-primary-content shadow-md">
                    <div class="h-14 px-3 lg:px-5 flex items-center gap-3">
                        <label for="admin-drawer" class="btn btn-ghost btn-square btn-sm text-primary-content lg:hidden" aria-label="Ouvrir le menu">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </label>

                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                            <img src="{{ asset('images/logo.jpg') }}" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-primary-content/30">
                            <div class="min-w-0 leading-tight">
                                <div class="font-semibold truncate">{{ config('hotel.name') }}</div>
                                <div class="text-[11px] uppercase tracking-wider text-primary-content/70 flex items-center gap-1.5">
                                    <span class="status status-success"></span> Extranet
                                </div>
                            </div>
                        </a>

                        <div class="ms-auto flex items-center gap-1">
                            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm text-primary-content hidden sm:inline-flex">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                                Voir le site
                            </a>

                            <a href="{{ route('admin.booking-requests.index', ['status' => 'pending']) }}" class="btn btn-ghost btn-square btn-sm text-primary-content" aria-label="Demandes en attente : {{ $pendingRequestsCount }}">
                                <div class="indicator">
                                    @if($pendingRequestsCount > 0)
                                        <span class="indicator-item badge badge-accent badge-xs">{{ $pendingRequestsCount }}</span>
                                    @endif
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
                                </div>
                            </a>

                            <div class="dropdown dropdown-end">
                                <div tabindex="0" role="button" class="btn btn-ghost btn-sm text-primary-content gap-2 px-1.5" aria-label="Menu du compte">
                                    <div class="avatar avatar-placeholder">
                                        <div class="w-8 rounded-full bg-accent text-accent-content">
                                            <span class="text-xs font-semibold">{{ $initials }}</span>
                                        </div>
                                    </div>
                                    <span class="hidden md:inline max-w-40 truncate">{{ $user->name }}</span>
                                </div>
                                <ul tabindex="0" class="dropdown-content menu bg-base-100 text-base-content rounded-box z-50 w-60 p-2 mt-2 shadow-lg border border-base-300">
                                    <li class="menu-title">
                                        <span class="text-base-content">{{ $user->name }}</span>
                                        <span class="font-normal text-xs">{{ $user->email }} · {{ $user->isManager() ? 'Gérant' : 'Staff' }}</span>
                                    </li>
                                    <li><a href="{{ route('profile.edit') }}">Mon profil</a></li>
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="w-full text-left">Déconnexion</button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="flex flex-1">
                    <aside class="hidden lg:block w-64 shrink-0 bg-base-100 border-r border-base-300 sticky top-14 h-[calc(100dvh-3.5rem)]">
                        @include('layouts.navigation')
                    </aside>

                    <main class="flex-1 min-w-0 p-6">
                        @isset($header)
                            <div class="mb-6">{{ $header }}</div>
                        @endisset

                        @if (session('status'))
                            <div role="alert" class="alert alert-success mb-6">
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        @if (session('error'))
                            <div role="alert" class="alert alert-error mb-6">
                                <span>{{ session('error') }}</span>
                            </div>
                        @endif

                        {{ $slot }}
                    </main>
                </div>
            </div>

            <div class="drawer-side z-50 lg:hidden">
                <label for="admin-drawer" aria-label="Fermer le menu" class="drawer-overlay"></label>
                <aside class="w-72 min-h-full bg-base-100">
                    @include('layouts.navigation')
                </aside>
            </div>
        </div>
    </body>
</html>
