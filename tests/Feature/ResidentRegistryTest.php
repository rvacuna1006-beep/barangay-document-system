<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'staff', 'is_active' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Maria',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'suffix' => '',
            'sex' => 'female',
            'date_of_birth' => '1985-04-12',
            'civil_status' => 'Married',
            'nationality' => 'Filipino',
            'contact_number' => '09171234567',
            'address' => 'Purok 1, Barangay Sample',
            'residency_status' => 'active',
            'data_privacy_consent' => '1',
        ], $overrides);
    }

    private function storedResident(array $overrides = []): Resident
    {
        $data = $this->payload($overrides);
        unset($data['data_privacy_consent']);

        return Resident::create($data + [
            'data_privacy_consent_at' => now(),
            'consent_source' => 'walk_in',
        ]);
    }

    public function test_admin_can_register_a_resident_with_consent(): void
    {
        $purok = Purok::create(['name' => 'Purok 1', 'type' => 'purok']);

        $this->actingAs($this->admin())
            ->post(route('admin.residents.store'), $this->payload([
                'purok_id' => $purok->id,
                'is_senior_citizen' => '1',
            ]))
            ->assertRedirect();

        $resident = Resident::firstOrFail();
        $this->assertSame('Maria Santos Dela Cruz', $resident->fullName());
        $this->assertTrue($resident->is_senior_citizen);
        $this->assertFalse($resident->is_pwd);
        $this->assertSame($purok->id, $resident->purok_id);
        $this->assertNotNull($resident->data_privacy_consent_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'resident_created']);
    }

    public function test_resident_record_requires_explicit_privacy_consent(): void
    {
        $payload = $this->payload();
        unset($payload['data_privacy_consent']);

        $this->actingAs($this->admin())
            ->post(route('admin.residents.store'), $payload)
            ->assertSessionHasErrors('data_privacy_consent');

        $this->assertDatabaseCount('residents', 0);
    }

    public function test_registry_is_restricted_to_administrators(): void
    {
        $this->actingAs($this->staff())->get(route('admin.residents.index'))->assertForbidden();
        $this->actingAs($this->staff())->get(route('admin.households.index'))->assertForbidden();
    }

    public function test_registry_filters_by_sector_and_purok(): void
    {
        $purok = Purok::create(['name' => 'Purok 2', 'type' => 'purok']);
        $this->storedResident(['purok_id' => $purok->id, 'is_pwd' => true]);
        $this->storedResident(['first_name' => 'Juan', 'last_name' => 'Bautista', 'sex' => 'male', 'is_pwd' => false]);

        $this->actingAs($this->admin())
            ->get(route('admin.residents.index', ['sector' => 'pwd', 'purok' => $purok->id]))
            ->assertOk()
            ->assertSee('Maria Santos Dela Cruz')
            ->assertDontSee('Bautista');
    }

    public function test_household_gets_generated_number_and_groups_members(): void
    {
        $purok = Purok::create(['name' => 'Purok 3', 'type' => 'purok']);

        $this->actingAs($this->admin())
            ->post(route('admin.households.store'), ['purok_id' => $purok->id, 'address' => 'Block 4 Lot 2'])
            ->assertRedirect(route('admin.households.index'));

        $household = Household::firstOrFail();
        $this->assertStringStartsWith('HH-', $household->household_number);

        $this->storedResident(['household_id' => $household->id, 'is_household_head' => true]);

        $this->actingAs($this->admin())
            ->get(route('admin.households.show', $household))
            ->assertOk()
            ->assertSee($household->household_number)
            ->assertSee('Maria Santos Dela Cruz');
    }

    public function test_staff_can_encode_a_walk_in_request_linked_to_a_resident(): void
    {
        $resident = $this->storedResident();
        $type = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $response = $this->actingAs($this->staff())->post(route('staff.walk-in.store'), [
            'document_type_id' => $type->id,
            'resident_id' => $resident->id,
            'first_name' => 'Maria',
            'last_name' => 'Dela Cruz',
            'date_of_birth' => '1985-04-12',
            'civil_status' => 'Married',
            'nationality' => 'Filipino',
            'address' => 'Purok 1, Barangay Sample',
            'purpose' => 'Employment requirement',
            'identity_verified' => '1',
        ]);

        $record = DocumentRequest::firstOrFail();
        $response->assertRedirect(route('staff.requests.show', $record));
        $this->assertSame('walk_in', $record->source);
        $this->assertSame($resident->id, $record->resident_id);
        $this->assertSame('pending', $record->status);
        $this->assertSame('Maria Dela Cruz', $record->applicantName());
        $this->assertStringNotContainsString('Maria', (string) $record->getRawOriginal('personal_data'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'walk_in_request_created']);
        $this->assertDatabaseHas('request_status_logs', ['document_request_id' => $record->id, 'to_status' => 'pending']);
    }

    public function test_duplicate_name_and_birth_date_is_blocked_with_a_link_to_the_existing_record(): void
    {
        $admin = $this->admin();
        $existing = $this->storedResident();

        $this->actingAs($admin)->get(route('admin.residents.create'))->assertOk();

        $response = $this->actingAs($admin)->post(route('admin.residents.store'), $this->payload([
            'first_name' => '  MARIA ',
            'last_name' => 'dela cruz',
        ]));

        $response->assertRedirect(route('admin.residents.create'));
        $response->assertSessionHas('duplicate_resident_id', $existing->id);
        $this->assertDatabaseCount('residents', 1);

        $this->actingAs($admin)->get(route('admin.residents.create'))
            ->assertOk()
            ->assertSee('Possible duplicate')
            ->assertSee(route('admin.residents.show', $existing));
    }

    public function test_same_name_with_a_different_birth_date_is_not_treated_as_a_duplicate(): void
    {
        $this->storedResident();

        $this->actingAs($this->admin())
            ->post(route('admin.residents.store'), $this->payload(['date_of_birth' => '1990-01-01']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('residents', 2);
    }

    public function test_walk_in_rejects_an_inactive_document_type(): void
    {
        $type = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $type->update(['is_active' => false]);

        $this->actingAs($this->staff())->post(route('staff.walk-in.store'), [
            'document_type_id' => $type->id,
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'date_of_birth' => '1990-01-01',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2, Barangay Sample',
            'purpose' => 'School requirement',
            'identity_verified' => '1',
        ])->assertSessionHasErrors('document_type_id');

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_walk_in_requires_counter_identity_attestation(): void
    {
        $type = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $this->actingAs($this->staff())->post(route('staff.walk-in.store'), [
            'document_type_id' => $type->id,
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'date_of_birth' => '1990-01-01',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2, Barangay Sample',
            'purpose' => 'School requirement',
        ])->assertSessionHasErrors('identity_verified');

        $this->assertDatabaseCount('document_requests', 0);
    }
}
