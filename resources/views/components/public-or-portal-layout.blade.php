@props([
    'title' => config('company.name', 'Arctic Hero'),
    'bodyClass' => 'bg-[#f1f1ef] text-[#171714] antialiased',
    'utilityTag' => 'CITY · AIRPORT · GROUP',
    'activeNav' => '',
    'footerLabel' => 'Oulu, Finland',
    'footerLinkUrl' => null,
    'footerLinkLabel' => 'Contact our team',
])

@auth
    <x-app-layout :body-class="$bodyClass">
        <x-slot:title>{{ $title }}</x-slot:title>
        @isset($head)
            <x-slot:head>{{ $head }}</x-slot:head>
        @endisset

        {{ $slot }}
    </x-app-layout>
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }}</title>
        {{ $head ?? '' }}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="{{ $bodyClass }}" data-portal-shell="public">
        <a class="admin-skip-link" href="#main-content">Skip to main content</a>

        <header class="site-header" data-portal-header="public" x-data="{ open: false }">
            <div class="utility-bar">
                <div class="utility-inner">
                    <div class="utility-contact">
                        <a href="tel:{{ config('company.phone') }}">{{ config('company.phone') }}</a>
                        <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>
                    </div>
                    <div class="utility-social">
                        <span>OULU, FINLAND</span>
                        <span>{{ $utilityTag }}</span>
                    </div>
                </div>
            </div>
            <div class="header-inner">
                <a href="{{ url('/') }}" class="brand" aria-label="Arctic Hero home"><span class="brand-mark"></span><span>ARCTIC <b>HERO</b></span></a>
                <nav class="desktop-nav" aria-label="Main navigation">
                    <a href="{{ url('/') }}#services">Services</a>
                    <a href="{{ route('fleet.index') }}" @if ($activeNav === 'fleet') aria-current="page" @endif>Our fleet</a>
                    <a href="{{ route('booking.create') }}" @if ($activeNav === 'booking') aria-current="page" @endif>Book a ride</a>
                    <a href="{{ route('routes.index') }}" @if ($activeNav === 'routes') aria-current="page" @endif>Oulu routes</a>
                    <a href="{{ route('safe-routing.index') }}" @if ($activeNav === 'safe-routing') aria-current="page" @endif>Safe routing</a>
                    <a href="{{ route('journey-planner.index') }}" @if ($activeNav === 'journey-planner') aria-current="page" @endif>Journey planner</a>
                    <a href="{{ route('contact.index') }}" @if ($activeNav === 'contact') aria-current="page" @endif>Contact</a>
                </nav>
                <div class="header-actions">
                    <a href="{{ route('login') }}" class="text-link">Log in</a>
                    <a href="{{ route('booking.create') }}" class="button button-small">Book a taxi <span class="arrow">↗</span></a>
                </div>
                <button type="button" class="menu-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-label="Toggle navigation"><span></span><span></span></button>
                <nav x-cloak x-show="open" class="mobile-nav" aria-label="Mobile navigation">
                    <a href="{{ url('/') }}#services" @click="open = false">Services</a>
                    <a href="{{ route('fleet.index') }}" @if ($activeNav === 'fleet') aria-current="page" @endif @click="open = false">Our fleet</a>
                    <a href="{{ route('booking.create') }}" @if ($activeNav === 'booking') aria-current="page" @endif @click="open = false">Book a ride</a>
                    <a href="{{ route('routes.index') }}" @if ($activeNav === 'routes') aria-current="page" @endif @click="open = false">Oulu routes</a>
                    <a href="{{ route('safe-routing.index') }}" @if ($activeNav === 'safe-routing') aria-current="page" @endif @click="open = false">Safe routing</a>
                    <a href="{{ route('journey-planner.index') }}" @if ($activeNav === 'journey-planner') aria-current="page" @endif @click="open = false">Journey planner</a>
                    <a href="{{ route('contact.index') }}" @if ($activeNav === 'contact') aria-current="page" @endif @click="open = false">Contact</a>
                </nav>
            </div>
        </header>

        <main id="main-content" tabindex="-1">
            {{ $slot }}
        </main>

        <footer class="site-footer" data-portal-footer="public">
            <div class="fleet-footer-row">
                <a href="{{ url('/') }}" class="brand light-brand"><span class="brand-mark"></span><span>ARCTIC <b>HERO</b></span></a>
                <span>{{ $footerLabel }}</span>
                <a href="{{ $footerLinkUrl ?? route('contact.index') }}">{{ $footerLinkLabel }}</a>
                <span>© {{ date('Y') }} {{ config('company.name', 'Arctic Hero') }}</span>
            </div>
        </footer>

        <x-ui.toast-stack />
    </body>
    </html>
@endauth
