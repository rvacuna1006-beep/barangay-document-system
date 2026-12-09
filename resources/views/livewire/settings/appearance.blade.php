<section class="w-full">
    @include('partials.settings-heading')
    <x-settings.layout :heading="__('Appearance')" :subheading="__('Choose a comfortable color mode for your barangay workspace.')">
        <div class="appearance-settings" data-appearance-settings>
            <div class="appearance-choices" role="group" aria-label="Color mode">
                <button class="appearance-choice" type="button" data-appearance-mode="light" aria-pressed="false">
                    <span aria-hidden="true">☀</span><strong>Light</strong><small>Bright and clear</small>
                </button>
                <button class="appearance-choice" type="button" data-appearance-mode="dark" aria-pressed="false">
                    <span aria-hidden="true">☾</span><strong>Dark</strong><small>Easy on the eyes</small>
                </button>
                <button class="appearance-choice" type="button" data-appearance-mode="system" aria-pressed="false">
                    <span aria-hidden="true">◫</span><strong>Auto</strong><small>Follow device</small>
                </button>
            </div>
            <p class="appearance-description" role="status" data-appearance-status>Saved in this browser for your staff pages and public forms.</p>
        </div>
    </x-settings.layout>
</section>
