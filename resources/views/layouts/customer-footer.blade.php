<footer class="customer-footer" data-portal-footer="customer">
    <div class="customer-footer-inner">
        <a href="{{ route('dashboard') }}" class="customer-brand" aria-label="{{ config('company.name') }} Passenger Portal">
            <span class="customer-brand-mark">A</span>
            <span>ARCTIC <b>HERO</b></span>
        </a>

        <nav class="customer-footer-links" aria-label="Customer portal footer links">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('booking.create') }}">Book a ride</a>
            <a href="{{ route('safe-routing.index') }}">Safe routing</a>
            <a href="{{ route('journey-planner.index') }}">Journey planner</a>
            <a href="{{ route('notifications.index') }}">Notifications</a>
            <a href="{{ route('contact.index') }}">Support</a>
        </nav>

        <span class="customer-footer-copy">Oulu, Finland · © {{ date('Y') }} {{ config('company.name', 'Arctic Hero') }}</span>
    </div>
</footer>
