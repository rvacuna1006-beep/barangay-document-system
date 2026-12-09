<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function requestRecord(): DocumentRequest
    {
        return DocumentRequest::create([
            'reference' => 'BRG-ROLE-1',
            'tracking_token_hash' => hash('sha256', 'role-token'),
            'document_type_id' => DocumentType::where('slug', 'barangay-clearance')->firstOrFail()->id,
            'personal_data' => [
                'first_name' => 'Test', 'last_name' => 'Applicant',
                'address' => 'Purok 1, Barangay Sample', 'purpose' => 'Employment',
            ],
            'privacy_accepted_at' => now(),
        ]);
    }

    public function test_administrator_keeps_full_back_office_access(): void
    {
        $admin = $this->user('admin');

        foreach ([
            route('admin.settings'),
            route('admin.templates'),
            route('admin.staff'),
            route('admin.audit-logs'),
            route('admin.residents.index'),
            route('staff.requests.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_secretary_runs_the_registry_and_requests_but_not_accounts_settings_or_templates(): void
    {
        $secretary = $this->user('secretary');

        $this->actingAs($secretary)->get(route('admin.residents.index'))->assertOk();
        $this->actingAs($secretary)->get(route('admin.residents.create'))->assertOk();
        $this->actingAs($secretary)->get(route('staff.requests.index'))->assertOk();

        $this->actingAs($secretary)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($secretary)->get(route('admin.staff'))->assertForbidden();
        $this->actingAs($secretary)->get(route('admin.templates'))->assertForbidden();
        $this->actingAs($secretary)->get(route('admin.audit-logs'))->assertForbidden();
        // The saved public QR address stays with administrators.
        $this->actingAs($secretary)->post(route('admin.qr-address.update'), ['qr_public_url' => 'https://example.test'])->assertForbidden();
    }

    public function test_clerk_can_encode_walk_ins_and_manage_the_registry(): void
    {
        $clerk = $this->user('clerk');

        $this->actingAs($clerk)->get(route('staff.walk-in.create'))->assertOk();
        $this->actingAs($clerk)->get(route('admin.residents.create'))->assertOk();
        $this->actingAs($clerk)->get(route('staff.qr'))->assertOk();
        $this->actingAs($clerk)->get(route('staff.requests.index'))->assertOk();
        $this->actingAs($clerk)->get(route('admin.staff'))->assertForbidden();
        $this->actingAs($clerk)->get(route('admin.settings'))->assertForbidden();
    }

    public function test_treasurer_can_read_requests_and_permits_but_cannot_process_or_encode(): void
    {
        $treasurer = $this->user('treasurer');
        $record = $this->requestRecord();

        $this->actingAs($treasurer)->get(route('staff.requests.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('staff.requests.show', $record))->assertOk();
        $this->actingAs($treasurer)->get(route('staff.business-permits.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('staff.reports'))->assertOk();

        $this->actingAs($treasurer)->get(route('staff.walk-in.create'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('staff.qr'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('admin.residents.index'))->assertForbidden();
        $this->actingAs($treasurer)
            ->post(route('staff.requests.status', $record), ['status' => 'under_review'])
            ->assertForbidden();
        $this->assertSame('pending', $record->fresh()->status);
    }

    public function test_lupon_can_read_the_registry_but_cannot_encode_or_open_the_request_queue(): void
    {
        $lupon = $this->user('lupon');

        $this->actingAs($lupon)->get(route('admin.residents.index'))->assertOk();
        $this->actingAs($lupon)->get(route('admin.households.index'))->assertOk();

        $this->actingAs($lupon)->get(route('admin.residents.create'))->assertForbidden();
        $this->actingAs($lupon)->get(route('staff.requests.index'))->assertForbidden();
        $this->actingAs($lupon)->get(route('staff.walk-in.create'))->assertForbidden();
    }

    public function test_resident_profile_hides_encoding_controls_from_read_only_roles(): void
    {
        $lupon = $this->user('lupon');
        $resident = \App\Models\Resident::create([
            'first_name' => 'Maria', 'last_name' => 'Dela Cruz', 'sex' => 'female',
            'date_of_birth' => '1985-04-12', 'civil_status' => 'Married',
            'nationality' => 'Filipino', 'residency_status' => 'active',
        ]);

        $this->actingAs($lupon)->get(route('admin.residents.show', $resident))
            ->assertOk()
            ->assertDontSee('Update record')
            ->assertDontSee('Save changes');
    }

    public function test_deactivated_officer_is_blocked_everywhere(): void
    {
        $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => false]);

        $this->actingAs($secretary)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($secretary)->get(route('admin.residents.index'))->assertForbidden();
    }

    public function test_administrator_can_create_an_account_with_each_new_role(): void
    {
        $admin = $this->user('admin');

        foreach (['secretary', 'treasurer', 'clerk', 'lupon'] as $index => $role) {
            $this->actingAs($admin)->post(route('admin.staff.store'), [
                'name' => 'Officer '.$index,
                'email' => $role.'@barangay.test',
                'password' => 'correct-horse-battery-'.$index,
                'role' => $role,
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(4, User::whereIn('role', ['secretary', 'treasurer', 'clerk', 'lupon'])->count());
    }
}
