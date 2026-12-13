<footer class="admin-footer" data-portal-footer="admin">
    <div class="admin-footer-inner">
        <span><strong>{{ config('company.name', 'Arctic Hero') }}</strong> · Admin Operations Portal · Oulu, Finland</span>
        <nav class="admin-footer-links" aria-label="Admin footer links">
            <a href="{{ route('admin.dashboard') }}">Overview</a>
            <a href="{{ route('admin.dispatch.index') }}">Dispatch</a>
            <a href="{{ route('safe-routing.index') }}">Safe-routing</a>
            <a href="{{ route('admin.analytics.index') }}">Analytics</a>
        </nav>
        <span>© {{ date('Y') }} {{ config('company.name', 'Arctic Hero') }}</span>
    </div>
</footer>
