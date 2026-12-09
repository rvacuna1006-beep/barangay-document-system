@props(['title' => 'Account settings'])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="same-origin">
    <link rel="stylesheet" href="/css/barangay.css?v=20261015">
    <link rel="stylesheet" href="/css/barangay-enhancements.css?v=20261015-2">
    {{-- Apply the theme after the shared base stylesheet to preserve light/dark tokens. --}}
    <link rel="stylesheet" href="/css/barangay-theme.css?v=20261015-3">
    <link rel="stylesheet" href="/css/barangay-unified.css?v=20261015-4">
    <link rel="stylesheet" href="/css/barangay-v1-4.css?v=20261015-1">
    <script src="/js/barangay-v1-4.js?v=20261015-1" defer></script>
</head>
<body class="staff-body account-body">
    <a class="skip-link" href="#staff-main-content">Skip to account settings</a>
    <div class="staff-shell" id="staff-shell">
        @include('layouts.partials.navigation')
        <div class="staff-main">
            @php
                $shellTitle = request()->routeIs('security.edit') ? 'Account security' : (request()->routeIs('appearance.edit') ? 'Appearance settings' : 'Profile settings');
            @endphp
            @include('layouts.partials.topbar')
            <main class="staff-content account-content" id="staff-main-content" tabindex="-1">
                @if(session('success'))<div class="notice notice-success" role="status">{{ session('success') }}</div>@endif
                {{ $slot }}
            </main>
        </div>
    </div>
    @persist('toast')
        <flux:toast.group><flux:toast /></flux:toast.group>
    @endpersist
    @fluxScripts
</body>
</html>
