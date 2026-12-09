@props(['title' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? 'Staff access'])
    <link rel="stylesheet" href="/css/barangay-unified.css?v=20261015-4">
    <link rel="stylesheet" href="/css/barangay-v1-4.css?v=20261015-1">
    <script src="/js/barangay-v1-4.js?v=20261015-1" defer></script>
</head>
<body class="auth-body">
    <a href="#auth-main" class="skip-link">Skip to form</a>
    <main class="auth-shell" id="auth-main">
        <aside class="auth-brand-panel" aria-label="Barangay Document Services">
            <div class="auth-brand-title"><span class="auth-mark">B</span><span><strong>Barangay Office</strong><small>Document Services</small></span></div>
            <div class="auth-brand-message">
                <span class="auth-kicker">STAFF WORKSPACE</span>
                <h1>Making document requests simpler.</h1>
                <p>Receive, review, approve, and prepare barangay documents in one secure workspace.</p>
                <div class="auth-step-list" aria-label="Document processing steps">
                    <span>01 &nbsp; Receive requests</span><span>02 &nbsp; Verify details</span><span>03 &nbsp; Prepare documents</span>
                </div>
            </div>
            <p class="auth-brand-foot">For authorized barangay personnel only.</p>
        </aside>
        <section class="auth-form-side" aria-label="Staff account">
            <div class="auth-form-frame">
                <div class="auth-mobile-brand"><span class="auth-mark">B</span><span><strong>Barangay Office</strong><small>Document Services</small></span></div>
                <div class="auth-panel">
                    {{ $slot }}
                </div>
                <div class="auth-under-links"><a href="{{ route('home', [], false) }}">← Back to resident services</a><span>Secure staff access</span></div>
            </div>
        </section>
    </main>
    @persist('toast')
        <flux:toast.group><flux:toast /></flux:toast.group>
    @endpersist
    @fluxScripts
</body>
</html>
