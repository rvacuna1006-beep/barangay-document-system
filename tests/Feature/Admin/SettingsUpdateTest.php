<?php

namespace Tests\Feature\Admin;

use App\Models\BarangaySetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function validDetails(): array
    {
        return [
            'name' => 'Barangay Example Demo',
            'municipality' => 'Example City',
            'province' => 'Example Province',
            'office_address' => 'Sample address for testing',
            'signatory_name' => 'Sample Official',
            'signatory_title' => 'Punong Barangay',
            'privacy_notice' => str_repeat('For this demo, information is used to process document requests only. ', 3),
        ];
    }

    public function test_enabling_applications_is_saved_and_persists_after_refresh(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->administrator())
            ->put(route('admin.settings.update'), array_merge($this->validDetails(), ['accepting_requests' => '1']))
            ->assertRedirect(route('admin.settings'));

        $this->assertTrue(BarangaySetting::firstOrFail()->fresh()->accepting_requests);
        $this->get(route('admin.settings'))->assertOk()->assertSee('Saved application status: ENABLED');
        $this->get('/request/barangay-clearance')->assertOk();
    }

    public function test_starter_privacy_notice_prevents_enabling_and_shows_error(): void
    {
        $this->seed(DatabaseSeeder::class);
        $defaultNotice = BarangaySetting::firstOrFail()->privacy_notice;
        $this->actingAs($this->administrator())
            ->put(route('admin.settings.update'), array_merge($this->validDetails(), [
                'privacy_notice' => $defaultNotice,
                'accepting_requests' => '1',
            ]))
            ->assertSessionHasErrors('privacy_notice');
        $this->assertFalse(BarangaySetting::firstOrFail()->fresh()->accepting_requests);
        $this->get('/request/barangay-clearance')->assertStatus(503);
    }

    public function test_unchecking_checkbox_saves_disabled_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        BarangaySetting::firstOrFail()->update(['accepting_requests' => true]);
        $this->actingAs($this->administrator())
            ->put(route('admin.settings.update'), $this->validDetails())
            ->assertRedirect(route('admin.settings'));
        $this->assertFalse(BarangaySetting::firstOrFail()->fresh()->accepting_requests);
    }
}
