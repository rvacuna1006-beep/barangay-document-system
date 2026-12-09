<?php

namespace Tests\Feature;

use App\Models\BarangaySetting;
use App\Models\BlotterCase;
use App\Models\BlotterParty;
use App\Models\ConsentRecord;
use App\Models\DataProtectionOfficer;
use App\Models\DataSubjectRequest;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\PrivacyNoticeVersion;
use App\Models\Resident;
use App\Models\User;
use App\Support\ConsentRecorder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyComplianceTest extends TestCase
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
            'data_privacy_consent_at' => now(),
            'consent_source' => 'walk_in',
        ], $overrides));
    }

    private function request(Resident $resident, array $overrides = []): DocumentRequest
    {
        return DocumentRequest::create(array_merge([
            'reference' => 'BRG-TEST-'.uniqid(),
            'tracking_token_hash' => hash('sha256', 'token'),
            'document_type_id' => DocumentType::where('is_printable', true)->firstOrFail()->id,
            'resident_id' => $resident->id,
            'source' => 'walk_in',
            'personal_data' => ['first_name' => 'Ana', 'last_name' => 'Reyes', 'address' => 'Purok 2', 'purpose' => 'Employment'],
            'privacy_accepted_at' => now(),
            'status' => 'released',
            'released_at' => now(),
        ], $overrides));
    }

    public function test_only_privacy_roles_can_open_the_compliance_page(): void
    {
        $this->actingAs($this->actor('admin'))->get(route('admin.privacy'))->assertOk()->assertSee('Data privacy compliance');
        $this->actingAs($this->actor('secretary'))->get(route('admin.privacy'))->assertOk();
        $this->actingAs($this->actor('clerk'))->get(route('admin.privacy'))->assertForbidden();
    }

    public function test_publishing_a_notice_version_supersedes_the_previous_one(): void
    {
        $initial = PrivacyNoticeVersion::current();
        $this->assertNotNull($initial);

        $body = 'The barangay collects only the information needed to process your request. Data is retained per the published schedule and you may contact the DPO for access, correction or erasure.';

        $this->actingAs($this->actor('admin'))
            ->post(route('admin.privacy.notices.store'), [
                'version' => '2.0',
                'title' => 'Barangay privacy notice (revised)',
                'body' => $body,
                'effective_at' => now()->toDateString(),
                'activate' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('2.0', PrivacyNoticeVersion::current()->version);
        $this->assertSame(hash('sha256', trim($body)), PrivacyNoticeVersion::current()->content_hash);
        $this->assertFalse($initial->fresh()->is_active);
        $this->assertSame(1, PrivacyNoticeVersion::where('is_active', true)->count());

        $this->actingAs($this->actor('admin'))
            ->post(route('admin.privacy.notices.store'), [
                'version' => '2.0',
                'title' => 'Duplicate',
                'body' => str_repeat('Duplicate version body. ', 4),
                'effective_at' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('version');
    }

    public function test_walk_in_and_registry_capture_consent_with_the_active_notice(): void
    {
        $notice = PrivacyNoticeVersion::current();
        $type = DocumentType::where('is_active', true)->whereNull('extra_fields')->firstOrFail();

        $this->actingAs($this->actor('staff'))
            ->post(route('staff.walk-in.store'), [
                'document_type_id' => $type->id,
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'date_of_birth' => '1990-02-03',
                'civil_status' => 'Single',
                'nationality' => 'Filipino',
                'address' => 'Purok 2, Barangay Sample',
                'purpose' => 'Employment requirement',
                'identity_verified' => '1',
            ])
            ->assertRedirect();

        $walkIn = ConsentRecord::where('source', 'walk_in')->firstOrFail();
        $this->assertSame($notice->id, $walkIn->privacy_notice_version_id);
        $this->assertSame($notice->content_hash, $walkIn->notice_hash);
        $this->assertSame('Ana Reyes', $walkIn->subject_name);

        $this->actingAs($this->actor('admin'))
            ->post(route('admin.residents.store'), [
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'sex' => 'female',
                'date_of_birth' => '1990-02-03',
                'civil_status' => 'Single',
                'nationality' => 'Filipino',
                'address' => 'Purok 2, Barangay Sample',
                'residency_status' => 'active',
                'data_privacy_consent' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('consent_records', ['source' => 'registry', 'privacy_notice_version_id' => $notice->id]);
    }

    public function test_online_submission_records_consent(): void
    {
        BarangaySetting::current()->update([
            'accepting_requests' => true,
            'name' => 'Barangay Sample',
            'signatory_name' => 'Maria Santos',
        ]);

        $type = DocumentType::where('slug', 'certificate-of-residency')->firstOrFail();

        $this->post(route('public.review.store', $type), [
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'date_of_birth' => '1990-02-03',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2, Barangay Sample',
            'purpose' => 'Employment requirement',
            'privacy_consent' => '1',
        ])->assertRedirect();

        $this->post(route('public.submit', $type), ['confirm_details' => '1'])->assertRedirect();

        $request = DocumentRequest::firstOrFail();
        $consent = ConsentRecord::where('source', 'online')->firstOrFail();

        $this->assertSame($request->id, $consent->document_request_id);
        $this->assertSame(PrivacyNoticeVersion::current()->content_hash, $consent->notice_hash);
    }

    public function test_dpo_is_recorded_and_published_publicly(): void
    {
        $this->actingAs($this->actor('admin'))
            ->post(route('admin.privacy.dpo.store'), [
                'name' => 'Juan Dela Cruz',
                'title' => 'Data Protection Officer',
                'email' => 'dpo@barangay-sample.test',
                'phone' => '09170000000',
                'designated_at' => now()->toDateString(),
                'activate' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('Juan Dela Cruz', DataProtectionOfficer::current()->name);

        $this->get(route('public.privacy'))
            ->assertOk()
            ->assertSee('Data Protection Officer')
            ->assertSee('Juan Dela Cruz')
            ->assertSee('dpo@barangay-sample.test');
    }

    public function test_export_produces_a_json_copy_and_logs_the_request(): void
    {
        $resident = $this->resident();
        $request = $this->request($resident);
        ConsentRecorder::record([
            'subject_name' => $resident->fullName(),
            'resident_id' => $resident->id,
            'document_request_id' => $request->id,
            'source' => 'registry',
            'purpose' => 'Resident registry record',
        ]);

        $response = $this->actingAs($this->actor('admin'))
            ->post(route('admin.privacy.residents.export', $resident));

        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('resident.first_name', 'Ana');
        $response->assertJsonPath('document_requests.0.reference', $request->reference);

        $this->assertDatabaseHas('data_subject_requests', ['resident_id' => $resident->id, 'type' => 'export']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'resident_data_exported']);
    }

    public function test_erasure_anonymizes_requests_and_consents_and_removes_the_registry_record(): void
    {
        $resident = $this->resident();
        $request = $this->request($resident);
        ConsentRecorder::record([
            'subject_name' => $resident->fullName(),
            'resident_id' => $resident->id,
            'source' => 'registry',
            'purpose' => 'Resident registry record',
        ]);

        $this->actingAs($this->actor('admin'))
            ->post(route('admin.privacy.residents.erase', $resident), [
                'confirm_name' => 'Ana Reyes',
                'reason' => 'Data subject requested erasure at the counter',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('residents', ['id' => $resident->id]);

        $fresh = $request->fresh();
        $this->assertNull($fresh->resident_id);
        $this->assertTrue($fresh->personal_data['anonymized']);

        $consent = ConsentRecord::firstOrFail();
        $this->assertSame('Anonymized data subject', $consent->subject_name);
        $this->assertNull($consent->resident_id);

        $this->assertDatabaseHas('data_subject_requests', ['type' => 'erasure', 'status' => 'completed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'resident_data_erased']);
    }

    public function test_erasure_is_refused_while_a_request_is_in_process_or_a_blotter_case_exists(): void
    {
        $admin = $this->actor('admin');
        $resident = $this->resident();
        $this->request($resident, ['status' => 'pending', 'released_at' => null]);

        $this->actingAs($admin)
            ->post(route('admin.privacy.residents.erase', $resident), [
                'confirm_name' => 'Ana Reyes',
                'reason' => 'Data subject requested erasure at the counter',
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('residents', ['id' => $resident->id]);

        $resident->requests()->update(['status' => 'released', 'released_at' => now()]);

        $case = BlotterCase::create([
            'case_number' => 'KP-2026-0001',
            'subject' => 'Neighbour dispute',
            'complaint_details' => 'Details of the complaint',
            'status' => 'filed',
        ]);
        BlotterParty::create([
            'blotter_case_id' => $case->id,
            'resident_id' => $resident->id,
            'role' => 'complainant',
            'name' => 'Ana Reyes',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.privacy.residents.erase', $resident), [
                'confirm_name' => 'Ana Reyes',
                'reason' => 'Data subject requested erasure at the counter',
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('residents', ['id' => $resident->id]);
    }

    public function test_retention_purge_dry_run_changes_nothing_and_force_enforces_the_schedule(): void
    {
        $resident = $this->resident();
        $oldClosed = $this->request($resident, ['status' => 'rejected', 'released_at' => null]);
        $recentClosed = $this->request($resident, ['status' => 'rejected', 'released_at' => null]);
        $oldReleased = $this->request($resident, ['status' => 'released']);

        $oldClosed->forceFill(['created_at' => now()->subMonths(24)])->saveQuietly();
        $oldReleased->forceFill(['created_at' => now()->subYears(7), 'released_at' => now()->subYears(7)])->saveQuietly();

        $this->artisan('barangay:privacy:purge')->assertSuccessful();
        $this->assertDatabaseHas('document_requests', ['id' => $oldClosed->id]);
        $this->assertArrayNotHasKey('anonymized', $oldReleased->fresh()->personal_data);

        $this->artisan('barangay:privacy:purge', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseMissing('document_requests', ['id' => $oldClosed->id]);
        $this->assertDatabaseHas('document_requests', ['id' => $recentClosed->id]);
        $this->assertTrue($oldReleased->fresh()->personal_data['anonymized']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'privacy_retention_purged']);
    }
}
