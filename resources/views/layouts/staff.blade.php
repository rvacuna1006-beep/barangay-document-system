<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="same-origin">
    <title>@yield('title', 'Dashboard') — Barangay Office</title>
    <script src="/js/barangay-ui.js?v=20261015-3"></script>
    <link rel="stylesheet" href="/css/barangay.css?v=20261015">
    <link rel="stylesheet" href="/css/barangay-enhancements.css?v=20261015-2">
    <link rel="stylesheet" href="/css/barangay-theme.css?v=20261015-3">
    <link rel="stylesheet" href="/css/barangay-unified.css?v=20261015-4">
    @stack('head')
    <link rel="stylesheet" href="/css/barangay-v1-4.css?v=20261015-1">
    <link rel="stylesheet" href="/css/barangay-workflow-v15.css?v=20261015-2">
    <script src="/js/barangay-v1-4.js?v=20261015-1" defer></script>
</head>
<body class="staff-body">
    <a class="skip-link" href="#staff-main-content">Skip to main content</a>
    <div class="staff-shell" id="staff-shell">
        @include('layouts.partials.navigation')
        <div class="staff-main">
            @php($shellTitle = trim($__env->yieldContent('title', 'Dashboard')))
            @include('layouts.partials.topbar')
            <main class="staff-content" id="staff-main-content" tabindex="-1">
                @if(session('success'))<div class="notice notice-success" role="status">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="notice notice-error" role="alert"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
