<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Barangay Online Services') — {{ $barangay->name ?? 'Barangay' }}</title>
    <script src="/js/barangay-ui.js?v=20261015-3"></script>
    <link rel="stylesheet" href="/css/barangay.css?v=20261015">
    <link rel="stylesheet" href="/css/barangay-enhancements.css?v=20261015-2">
    <link rel="stylesheet" href="/css/barangay-theme.css?v=20261015-3">
    <link rel="stylesheet" href="/css/barangay-v1-4.css?v=20261015-1">
    <link rel="stylesheet" href="/css/barangay-workflow-v15.css?v=20261015-2">
    <script src="/js/barangay-v1-4.js?v=20261015-1" defer></script>
</head>
<body class="public-body">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="public-header"><div class="container topbar">
        <a href="{{ route('home', [], false) }}" class="brand"><span class="brand-mark">B</span><span><strong>{{ $barangay->name ?? 'Barangay Services' }}</strong><small>Online Document Services</small></span></a>
        <nav class="top-links" aria-label="Public services"><a href="{{ route('home', [], false) }}">Services</a><a href="{{ route('public.track', [], false) }}">Track request</a><a href="{{ route('public.privacy', [], false) }}">Privacy</a><a href="{{ route('login', [], false) }}">Staff login</a></nav><label class="public-appearance" for="public-appearance"><span class="sr-only-ui">Appearance</span><select class="appearance-select" id="public-appearance" data-appearance-select aria-label="Appearance preference"><option value="light">☀ Light</option><option value="dark">☾ Dark</option><option value="system">◫ Auto</option></select></label>
    </div></header>
    <main class="container page-content" id="main-content" tabindex="-1">@yield('content')</main>
    <footer class="page-footer"><div class="container">Applications are subject to barangay verification and approval. No application form alone is an issued government document. Personal data is processed under RA 10173 — see the <a href="{{ route('public.privacy', [], false) }}">privacy notice</a>.</div></footer>
</body>
</html>
