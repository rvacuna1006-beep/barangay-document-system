<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedNavigationAuthDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_account_pages_share_one_navigation_system(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user)->get(route('staff.qr'))
            ->assertOk()
            ->assertSee('id="staff-sidebar"', false)
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('QR code posters');

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('id="staff-sidebar"', false)
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('account-settings-layout', false)
            ->assertSee('Account settings')
            ->assertDontSee('account-sidebar', false);
    }

    public function test_appearance_page_preserves_modes_and_navigation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('appearance.edit'))
            ->assertOk()
            ->assertSee('data-appearance-mode="light"', false)
            ->assertSee('data-appearance-mode="dark"', false)
            ->assertSee('data-appearance-mode="system"', false)
            ->assertSee('account-tabs', false);
    }

    public function test_login_and_forgot_password_have_shared_branded_layout(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('auth-shell', false)
            ->assertSee('Barangay Office')
            ->assertSee('Staff sign in');
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('auth-shell', false)
            ->assertSee('Barangay Office')
            ->assertSee('Forgot password');
    }
}
