/* Barangay UI 1.2 — browser-local appearance and adaptive staff navigation.
 * No network calls, no personal information stored. Safe without JavaScript: desktop navigation stays expanded.
 */
(function () {
    'use strict';
    var root = document.documentElement;
    var key = 'barangay.appearance.v1';
    var sidebarKey = 'barangay.sidebar.collapsed.v1';
    var mobileQuery = window.matchMedia('(max-width: 900px)');
    var schemeQuery = window.matchMedia('(prefers-color-scheme: dark)');
    function read(key, fallback) {
        try { return window.localStorage.getItem(key) || fallback; } catch (_) { return fallback; }
    }
    function store(key, value) {
        try { window.localStorage.setItem(key, value); } catch (_) { /* Private browsing/disabled storage. */ }
    }
    function valid(mode) { return ['light', 'dark', 'system'].includes(mode) ? mode : 'system'; }
    function currentMode() { return valid(read(key, 'system')); }
    function applyTheme(mode) {
        mode = valid(mode);
        var dark = mode === 'dark' || (mode === 'system' && schemeQuery.matches);
        root.dataset.theme = dark ? 'dark' : 'light';
        root.dataset.appearance = mode;
        root.classList.toggle('dark', dark); // Also supports Laravel Flux account/auth screens.
        root.style.colorScheme = dark ? 'dark' : 'light';
        document.querySelectorAll('[data-appearance-select]').forEach(function (select) {
            if (select.value !== mode) select.value = mode;
        });
        document.querySelectorAll('[data-appearance-mode]').forEach(function (button) {
            button.setAttribute('aria-pressed', String(button.dataset.appearanceMode === mode));
        });
        document.querySelectorAll('[data-appearance-status]').forEach(function (el) {
            el.textContent = (mode === 'system' ? 'Auto is active — following your device.' : (dark ? 'Dark mode is active.' : 'Light mode is active.')) + ' Saved for this browser.';
        });
    }
    function chooseTheme(mode) { store(key, valid(mode)); applyTheme(mode); }
    function closeMobileMenu(restoreFocus) {
        document.body.classList.remove('nav-open');
        document.querySelectorAll('[data-nav-toggle]').forEach(function (el) {
            el.setAttribute('aria-expanded', 'false');
            el.setAttribute('aria-label', 'Open navigation menu');
            if (restoreFocus) el.focus();
        });
    }
    function openMobileMenu() {
        document.body.classList.add('nav-open');
        document.querySelectorAll('[data-nav-toggle]').forEach(function (el) {
            el.setAttribute('aria-expanded', 'true');
            el.setAttribute('aria-label', 'Close navigation menu');
        });
        var first = document.querySelector('#staff-sidebar .sidebar-link');
        if (first) first.focus();
    }
    function applySidebarState() {
        root.dataset.sidebar = read(sidebarKey, 'false') === 'true' ? 'collapsed' : 'expanded';
        document.querySelectorAll('[data-sidebar-collapse]').forEach(function (el) {
            var collapsed = root.dataset.sidebar === 'collapsed';
            el.setAttribute('aria-expanded', String(!collapsed));
            el.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation');
            el.title = collapsed ? 'Expand navigation' : 'Collapse navigation';
        });
    }
    // Apply before CSS is parsed to avoid light/dark flashes.
    applyTheme(currentMode());
    applySidebarState();
    function syncUi() { applyTheme(currentMode()); applySidebarState(); }
    document.addEventListener('DOMContentLoaded', syncUi);
    document.addEventListener('livewire:navigated', syncUi);
    document.addEventListener('click', function (event) {
        var choice = event.target.closest('[data-appearance-mode]');
        if (choice) { chooseTheme(choice.dataset.appearanceMode); return; }
        if (event.target.closest('[data-sidebar-collapse]')) {
            var collapsed = root.dataset.sidebar !== 'collapsed';
            store(sidebarKey, String(collapsed)); applySidebarState(); return;
        }
        if (event.target.closest('[data-nav-toggle]')) {
            if (document.body.classList.contains('nav-open')) closeMobileMenu(true);
            else openMobileMenu();
            return;
        }
        if (event.target.closest('[data-nav-close], [data-nav-backdrop]')) { closeMobileMenu(true); return; }
        if (mobileQuery.matches && event.target.closest('#staff-sidebar a')) closeMobileMenu(false);
    });
    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-appearance-select]')) chooseTheme(event.target.value);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.body.classList.contains('nav-open')) closeMobileMenu(true);
    });
    if (schemeQuery.addEventListener) schemeQuery.addEventListener('change', function () {
        if (currentMode() === 'system') applyTheme('system');
    });
    if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', function () { closeMobileMenu(false); });
    window.addEventListener('storage', function (event) {
        if (event.key === key || event.key === sidebarKey) syncUi();
    });
})();
