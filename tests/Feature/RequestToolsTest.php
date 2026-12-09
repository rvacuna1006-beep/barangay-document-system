<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use App\Support\RolePermissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    /** The seeded service that collects "office visited" details. */
    private function extraType(): DocumentType
    {
        $type = DocumentType::where('is_active', true)->get()
            ->first(fn (DocumentType $type) => collect($type->extra_fields ?? [])
                ->contains(fn ($field) => ($field['key'] ?? '') === 'visited_office'));

        $this->assertNotNull($type, 'A seeded service should collect the office visited fields.');

        return $type;
    }

    private function printableType(): DocumentType
    {
        return DocumentType::where('is_printable', true)->whereHas('template')->orderBy('sort_order')->firstOrFail();
    }

    private function walkInPayload(DocumentType $type, array $extra = []): array
    {
        return [
            'document_type_id' => $type->id,
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'date_of_birth' => '1990-02-03',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2, Barangay Sample',
            'purpose' => 'Certificate for employment',
            'identity_verified' => '1',
            'extra' => $extra,
        ];
    }

    private function resident(array $overrides = []): Resident
    {
        return Resident::create(array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'sex' => 'female',
            'date_of_birth' => '1990-02-03',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2',
            'residency_status' => 'active',
            'residency_since' => '2020-01-15',
            'data_privacy_consent_at' => now(),
            'consent_source' => 'walk_in',
        ], $overrides));
    }

    private function makeRequest(DocumentType $type, array $overrides = []): DocumentRequest
    {
        return DocumentRequest::create(array_merge([
            'reference' => 'BRG-TEST-'.uniqid(),
            'tracking_token_hash' => hash('sha256', 'test-token'),
            'document_type_id' => $type->id,
            'source' => 'online',
            'personal_data' => [
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'date_of_birth' => '1990-02-03',
                'address' => 'Purok 2',
                'purpose' => 'Employment',
            ],
            'privacy_accepted_at' => now(),
            'status' => 'pending',
        ], $overrides));
    }

    public function test_walk_in_encoding_requires_the_selected_services_extra_fields(): void
    {
        $type = $this->extraType();

        $this->actingAs($this->actor('staff'))
            ->post(route('staff.walk-in.store'), $this->walkInPayload($type))
            ->assertSessionHasErrors('extra.visited_office');

        $this->assertSame(0, DocumentRequest::count());
    }

    public function test_walk_in_encoding_stores_only_the_selected_services_extra_fields(): void
    {
        $type = $this->extraType();

        $this->actingAs($this->actor('staff'))
            ->post(route('staff.walk-in.store'), $this->walkInPayload($type, [
                'visited_office' => 'Treasury',
                'visit_date' => today()->toDateString(),
                'visit_purpose' => 'Follow-up on records',
                'unexpected_field' => 'injected value',
            ]))
            ->assertRedirect();

        $extra = DocumentRequest::firstOrFail()->personal_data['extra'];

        $this->assertSame('Treasury', $extra['visited_office']);
        $this->assertArrayNotHasKey('unexpected_field', $extra);
    }

    public function test_staff_with_registry_access_can_link_an_online_request_to_a_resident(): void
    {
        $secretary = $this->actor('secretary');
        $resident = $this->resident();
        $request = $this->makeRequest($this->printableType());

        $this->actingAs($secretary)
            ->post(route('staff.requests.resident', $request), ['resident_id' => $resident->id])
            ->assertRedirect();

        $this->assertSame($resident->id, $request->fresh()->resident_id);
        $this->assertDatabaseHas('audit_logs', [
            'document_request_id' => $request->id,
            'action' => 'request_resident_linked',
        ]);

        $this->actingAs($secretary)
            ->post(route('staff.requests.resident', $request), ['resident_id' => $resident->id])
            ->assertStatus(422);
    }

    public function test_linking_requires_registry_access(): void
    {
        $role = collect(User::ROLES)->first(fn (string $role) => in_array($role, RolePermissions::MATRIX['requests.manage'] ?? [], true)
            && ! in_array($role, RolePermissions::MATRIX['registry.view'] ?? [], true));

        if ($role === null) {
            $this->markTestSkipped('Every role that manages requests can also view the registry.');
        }

        $request = $this->makeRequest($this->printableType());

        $this->actingAs($this->actor($role))
            ->post(route('staff.requests.resident', $request), ['resident_id' => $this->resident()->id])
            ->assertForbidden();
    }

    public function test_voiding_a_request_records_the_reason_and_blocks_printing(): void
    {
        $clerk = $this->actor('clerk');
        $request = $this->makeRequest($this->printableType());

        $this->actingAs($clerk)
            ->post(route('staff.requests.void', $request), ['reason' => 'Duplicate entry created by mistake'])
            ->assertRedirect();

        $fresh = $request->fresh();
        $this->assertSame('voided', $fresh->status);
        $this->assertSame('Duplicate entry created by mistake', $fresh->staff_note);
        $this->assertTrue($fresh->statusLogs()->where('to_status', 'voided')->exists());
        $this->assertDatabaseHas('audit_logs', [
            'document_request_id' => $request->id,
            'action' => 'request_voided',
        ]);

        $this->actingAs($clerk)->get(route('staff.requests.print', $request))->assertForbidden();
    }

    public function test_voiding_requires_a_reason_and_refuses_prepared_requests(): void
    {
        $clerk = $this->actor('clerk');
        $pending = $this->makeRequest($this->printableType());

        $this->actingAs($clerk)
            ->post(route('staff.requests.void', $pending), ['reason' => 'no'])
            ->assertSessionHasErrors('reason');

        $prepared = $this->makeRequest($this->printableType(), ['status' => 'ready_for_release']);

        $this->actingAs($clerk)
            ->post(route('staff.requests.void', $prepared), ['reason' => 'Wrong applicant details'])
            ->assertStatus(422);

        $this->assertSame('ready_for_release', $prepared->fresh()->status);

        $voided = $this->makeRequest($this->printableType(), ['status' => 'voided']);

        $this->actingAs($clerk)
            ->post(route('staff.requests.void', $voided), ['reason' => 'Voided twice'])
            ->assertStatus(422);
    }

    public function test_applicants_see_that_a_request_was_voided(): void
    {
        $request = $this->makeRequest($this->printableType(), ['status' => 'voided']);

        $this->get(route('public.status', ['reference' => $request->reference, 'token' => 'test-token']))
            ->assertOk()
            ->assertSee('Voided')
            ->assertSee('voided by the barangay');
    }

    public function test_residency_since_must_be_a_valid_past_date_and_is_stored(): void
    {
        $admin = $this->actor('admin');
        $payload = [
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'sex' => 'female',
            'date_of_birth' => '1990-02-03',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2',
            'residency_status' => 'active',
            'data_privacy_consent' => '1',
        ];

        $this->actingAs($admin)
            ->post(route('admin.residents.store'), $payload + ['residency_since' => '2999-01-01'])
            ->assertSessionHasErrors('residency_since');

        $this->actingAs($admin)
            ->post(route('admin.residents.store'), $payload + ['residency_since' => '2019-06-01'])
            ->assertRedirect();

        $this->assertSame(
            '2019-06-01',
            Resident::where('last_name', 'Reyes')->firstOrFail()->residency_since->toDateString(),
        );
    }

    public function test_print_snapshot_fills_tenure_placeholders_from_the_linked_resident(): void
    {
        $type = $this->printableType();
        $type->template->update(['body' => 'Resident since {{residency_since}} ({{residency_months}} months).']);

        $resident = $this->resident();
        $request = $this->makeRequest($type, ['status' => 'approved', 'resident_id' => $resident->id]);

        $this->actingAs($this->actor('clerk'))
            ->post(route('staff.requests.prepare', $request))
            ->assertRedirect();

        $months = (int) \Carbon\CarbonImmutable::parse('2020-01-15')->diffInMonths(today());

        $this->assertSame(
            'Resident since January 15, 2020 ('.$months.' months).',
            $request->fresh()->issuance->snapshot['body'],
        );
    }
}
