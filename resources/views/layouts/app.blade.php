<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? trim($title) : config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        {{ $head ?? '' }}

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased {{ $bodyClass ?? '' }}">
        @if (Auth::check() && Auth::user()->isAdmin())
            <div class="customer-app min-h-screen" data-portal-shell="admin">
                <a class="admin-skip-link" href="#main-content">Skip to main content</a>
                <div class="admin-shell">
                    @include('layouts.admin-sidebar')
                    <div class="admin-main flex min-h-screen flex-col">
                        @isset($header)
                            <header class="admin-content-header">
                                <div>{{ $header }}</div>
                            </header>
                        @endisset
                        <main id="main-content" tabindex="-1">{{ $slot }}</main>
                        @include('layouts.admin-footer')
                    </div>
                </div>
                <x-ui.toast-stack />
            </div>
        @elseif (Auth::check() && Auth::user()->isDriver())
            <div class="driver-shell flex min-h-screen flex-col" data-portal-shell="driver">
                <a class="admin-skip-link" href="#main-content">Skip to main content</a>
                @include('layouts.driver-header')
                @isset($header)
                    <header class="driver-content-header">
                        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset
                <main id="main-content" tabindex="-1">{{ $slot }}</main>
                @include('layouts.driver-footer')
                <x-ui.toast-stack />
            </div>
        @else
            <div class="customer-app flex min-h-screen flex-col" data-portal-shell="customer">
                <a class="admin-skip-link" href="#main-content">Skip to main content</a>
                @include('layouts.navigation')
                @isset($header)
                    <header class="bg-white shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset
                <main id="main-content" tabindex="-1">{{ $slot }}</main>
                @include('layouts.customer-footer')
                <x-ui.toast-stack />
            </div>
        @endif
    </body>
</html>
