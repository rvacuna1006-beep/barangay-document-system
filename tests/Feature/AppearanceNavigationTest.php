<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppearanceNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_has_collapsible_menu_and_color_selector(): void
    {
        $user = User::factory()->create(['role' => 'staff']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('data-nav-toggle', false)
            ->assertSee('data-appearance-select', false)
            ->assertSee('Document requests');
    }

    public function test_admin_settings_has_appearance_controls(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Appearance & theme', false)
            ->assertSee('data-appearance-mode="dark"', false)
            ->assertSee('data-appearance-mode="light"', false);
    }

    public function test_public_form_layout_has_theme_assets(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('barangay-theme.css', false)
            ->assertSee('barangay-ui.js', false);
    }
}
