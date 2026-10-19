<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="oceanview">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} — Admin</title>
        <link rel="icon" href="{{ asset('images/logo.jpg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-base-200 min-h-screen flex flex-col items-center justify-center p-6">
        <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2">
            <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('hotel.name') }}" class="h-16 w-auto rounded">
        </a>

        <div class="card w-full max-w-md bg-base-100 shadow border border-base-300">
            <div class="card-body">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
