@php
    $isDriverView = Auth::check() && Auth::user()->isDriver();
@endphp

<x-public-or-portal-layout
    :title="'Oulu Routes | '.config('company.name', 'Arctic Hero')"
    :body-class="Auth::check() ? 'routes-page' : 'site-shell routes-page'"
    utility-tag="CITY · AIRPORT · GROUP"
    active-nav="routes"
    footer-label="Oulu, Finland"
    :footer-link-url="route('contact.index')"
    footer-link-label="Contact our team"
>
    <x-slot:head>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
    </x-slot:head>

    <div class="routes-page-body">
        <section class="routes-hero">
            <img src="{{ asset('images/coastal-journey.jpg') }}" alt="Oulu coastline and city seen from above">
            <div class="routes-hero-copy">
                <p class="routes-eyebrow">Local knowledge · Oulu, Finland</p>
                <h1>Oulu is closer<br><span>than you think.</span></h1>
                <p>From the city centre to the airport, waterfront, and neighbourhood stops, find your destination and plan the ride.</p>
                <a href="#route-planner" class="routes-hero-link">Explore local stops <span>↓</span></a>
            </div>
            <span class="routes-hero-caption">City · Airport · Coast</span>
        </section>

        <section class="routes-summary" aria-label="Oulu route overview">
            <strong>{{ $locations->count() }} local stops</strong><span>City centre</span><span>Airport connections</span><span>Coastal destinations</span><a href="{{ route('safe-routing.index') }}" class="underline decoration-yellow-500 underline-offset-4 font-semibold">ML Safe-Routing Map ↗</a><a href="{{ route('journey-planner.index') }}" class="underline decoration-yellow-500 underline-offset-4 font-semibold">Multi-Stop Planner ↗</a>
        </section>

        <section class="routes-explorer" id="route-planner">
            <div class="routes-explorer-heading"><div><p class="routes-eyebrow">Navigate the city</p><h2>Find your stop.</h2></div><p>Select a location to see it on the map. Choose a suggested route to start a booking with both places filled in.</p></div>
            @if ($locations->isEmpty())
                <div class="routes-empty"><h2>Local stops are being updated.</h2><p>Contact our team and we’ll help plan your route.</p><a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a></div>
            @else
                <div class="routes-map-layout">
                    <div class="routes-stop-list" aria-label="Oulu locations">
                        @foreach ($locations as $location)
                            <button class="routes-stop" type="button" data-route-location="{{ $location->id }}" aria-label="Show {{ $location->name }} on map">
                                <span class="routes-stop-index">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="routes-stop-copy"><strong>{{ $location->name }}</strong><small>{{ $location->address }}</small></span>
                                <span class="routes-stop-category">{{ \Illuminate\Support\Str::headline($location->category) }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="routes-map-panel"><div id="routes-map" role="img" aria-label="Interactive map of Oulu locations"></div><div class="routes-map-note"><span class="routes-map-dot"></span> Active Arctic Hero stops</div></div>
                </div>
            @endif
        </section>

        @if ($popularRoutes->isNotEmpty())
            <section class="popular-routes">
                <div class="popular-routes-heading"><div><p class="routes-eyebrow">Start from the centre</p><h2>Popular routes.</h2></div><p>Distance and time are estimates. Your booking will show its own fare estimate before you submit.</p></div>
                <div class="popular-route-list">
                    @foreach ($popularRoutes as $route)
                        <article class="popular-route" data-route-pair data-origin-id="{{ $route['origin']->id }}" data-destination-id="{{ $route['destination']->id }}">
                            <div class="popular-route-count">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</div>
                            <div class="popular-route-main"><p>{{ $route['origin']->name }} <span>→</span></p><h3>{{ $route['destination']->name }}</h3><small>{{ $route['destination']->address }}</small></div>
                            <div class="popular-route-estimate"><strong>~{{ number_format($route['distance_km'], 1) }} km</strong><span>approx. {{ max(3, (int) ceil($route['distance_km'] / 35 * 60)) }} min</span></div>
                            <div class="popular-route-actions"><button type="button" data-show-route>Show route</button><a href="{{ route('booking.create', ['pickup_address' => $route['origin']->address, 'destination_address' => $route['destination']->address]) }}">Plan this ride <span>↗</span></a></div>
                        </article>
                    @endforeach
                </div>
                <p class="routes-estimate-note">Route distances are approximate estimates based on map coordinates; actual road distance and fare may vary.</p>
            </section>
        @endif

        @if ($isDriverView)
            <section class="routes-cta"><div><p class="routes-eyebrow">Driver operations</p><h2>Ready for your next trip.</h2><p>Return to your Driver Portal to view assigned pickups or check corridor risk scores.</p></div><a href="{{ route('driver.dashboard') }}" class="button">Back to Driver Portal <span class="arrow">↗</span></a></section>
        @else
            <section class="routes-cta"><div><p class="routes-eyebrow">Ready when you are</p><h2>Let’s get you there.</h2><p>Set your pickup, choose a vehicle, and see your estimated fare.</p></div><a href="{{ route('booking.create') }}" class="button">Plan your ride <span class="arrow">↗</span></a></section>
        @endif
    </div>

    <script type="application/json" data-route-locations>@json($mapLocations)</script>
</x-public-or-portal-layout>