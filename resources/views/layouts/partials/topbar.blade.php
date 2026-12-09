            <header class="staff-topbar">
                <div class="staff-topbar-start">
                    <button class="icon-action mobile-nav-toggle" type="button" data-nav-toggle aria-controls="staff-sidebar" aria-expanded="false" aria-label="Open navigation menu"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
                    <button class="icon-action desktop-nav-toggle" type="button" data-sidebar-collapse aria-controls="staff-sidebar" aria-expanded="true" aria-label="Collapse navigation" title="Collapse/expand navigation"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3H4v18h5M9 3v18M13 8l-4 4 4 4M19 3h1v18h-1"/></svg></button>
                    <div class="staff-page-name"><strong>{{ $shellTitle ?? 'Dashboard' }}</strong><small>Barangay Document Request & Printing</small></div>
                </div>
                <div class="staff-topbar-actions">
                    <label class="appearance-mini-label" for="staff-appearance">Appearance</label>
                    <select class="appearance-select" id="staff-appearance" data-appearance-select aria-label="Appearance preference"><option value="light">☀ Light</option><option value="dark">☾ Dark</option><option value="system">◫ Auto</option></select>
                    <a class="btn btn-ghost resident-portal-link" href="{{ route('home', [], false) }}" target="_blank" rel="noopener">Resident portal <span aria-hidden="true">↗</span></a>
                </div>
            </header>
