<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="customer-app min-h-screen">
            <a class="admin-skip-link" href="#main-content">Skip to main content</a>
            @if (Auth::check() && Auth::user()->isAdmin())
                <div class="admin-shell">
                    @include('layouts.admin-sidebar')
                    <div class="admin-main">
                        @isset($header)
                            <header class="admin-content-header">
                                <div>{{ $header }}</div>
                            </header>
                        @endisset
                        <main id="main-content" tabindex="-1">{{ $slot }}</main>
                    </div>
                </div>
            @else
                @include('layouts.navigation')
                @isset($header)
                    <header class="bg-white shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset
                <main id="main-content" tabindex="-1">{{ $slot }}</main>
            @endif
            <x-ui.toast-stack />
        </div>
    </body>
</html>
