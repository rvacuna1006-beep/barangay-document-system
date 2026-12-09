<div class="account-settings-layout">
    <nav class="account-tabs" aria-label="Account settings pages">
        <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.edit') ? 'is-current' : '' }}" {{ request()->routeIs('profile.edit') ? 'aria-current=page' : '' }}>Profile</a>
        <a href="{{ route('security.edit') }}" class="{{ request()->routeIs('security.edit') ? 'is-current' : '' }}" {{ request()->routeIs('security.edit') ? 'aria-current=page' : '' }}>Security</a>
        <a href="{{ route('appearance.edit') }}" class="{{ request()->routeIs('appearance.edit') ? 'is-current' : '' }}" {{ request()->routeIs('appearance.edit') ? 'aria-current=page' : '' }}>Appearance</a>
    </nav>
    <div class="account-card">
        <div class="account-card-heading">
            <h2>{{ $heading ?? '' }}</h2>
            <p>{{ $subheading ?? '' }}</p>
        </div>
        <div class="account-card-inner">{{ $slot }}</div>
    </div>
</div>
