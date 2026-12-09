<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceAuditV14Test extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load_shared_accessible_styles(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('barangay-v1-4.css', false)
            ->assertSee('Public services', false)
            ->assertSee('main-content', false);
    }

    public function test_admin_shell_has_same_design_system_as_account_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('barangay-v1-4.css', false)
            ->assertSee('staff-sidebar', false)
            ->assertSee('data-sidebar-collapse', false);
        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('barangay-v1-4.css', false)
            ->assertSee('staff-sidebar', false)
            ->assertSee('account-tabs', false);
    }

    public function test_staff_sign_in_uses_unified_auth_design(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('barangay-v1-4.css', false)
            ->assertSee('auth-brand-panel', false)
            ->assertSee('Staff sign in');
    }
}
