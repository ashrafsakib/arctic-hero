<footer class="driver-footer" data-portal-footer="driver">
    <div class="driver-footer-inner">
        <div class="driver-footer-brand">
            <a href="{{ route('driver.dashboard') }}" class="driver-brand" aria-label="{{ config('company.name') }} Driver Portal">
                <span class="driver-brand-mark">A</span>
                <span>ARCTIC <b>HERO</b><small>DRIVER OPERATIONS</small></span>
            </a>
            <p class="driver-footer-hotline">
                Dispatch desk:
                <a href="tel:{{ config('company.phone') }}">{{ config('company.phone') }}</a>
                ·
                <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>
            </p>
        </div>

        <nav class="driver-footer-links" aria-label="Driver footer links">
            <a href="{{ route('driver.dashboard') }}">My Trips</a>
            <a href="{{ route('safe-routing.index') }}">Safe-Routing Map</a>
            <a href="{{ route('routes.index') }}">Oulu Stops</a>
            <a href="{{ route('profile.edit') }}">Profile</a>
        </nav>

        <p class="driver-footer-copy">
            Oulu, Finland · Driver Portal · © {{ date('Y') }} {{ config('company.name', 'Arctic Hero') }}
        </p>
    </div>
</footer>
