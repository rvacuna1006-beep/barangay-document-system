<?php

namespace Tests\Feature;

use App\Models\DocumentIssuance;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\User;
use App\Support\DocumentVerification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function actor(string $role = 'clerk'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function approvedRequest(): DocumentRequest
    {
        $type = DocumentType::where('is_printable', true)->orderBy('sort_order')->firstOrFail();

        return DocumentRequest::create([
            'reference' => 'BRG-TEST-'.uniqid(),
            'tracking_token_hash' => hash('sha256', 'token'),
            'document_type_id' => $type->id,
            'source' => 'walk_in',
            'personal_data' => [
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'date_of_birth' => '1990-02-03',
                'civil_status' => 'Single',
                'nationality' => 'Filipino',
                'address' => 'Purok 2, Barangay Sample',
                'purpose' => 'Employment',
            ],
            'privacy_accepted_at' => now(),
            'status' => 'approved',
        ]);
    }

    private function prepare(DocumentRequest $request): DocumentIssuance
    {
        $this->actingAs($this->actor())
            ->post(route('staff.requests.prepare', $request))
            ->assertRedirect();

        return $request->fresh()->issuance;
    }

    public function test_preparing_a_document_assigns_a_unique_control_number_and_signed_qr(): void
    {
        $first = $this->prepare($this->approvedRequest());
        $second = $this->prepare($this->approvedRequest());

        $this->assertSame('BRG-'.now()->year.'-'.str_pad((string) $first->id, 6, '0', STR_PAD_LEFT), $first->control_number);
        $this->assertNotSame($first->control_number, $second->control_number);
        $this->assertNotEmpty($first->verification_token);

        $code = DocumentVerification::code($first);
        $this->assertSame(12, strlen($code));
        $this->assertStringContainsString('<svg', DocumentVerification::qrSvg($first));

        $this->get(route('public.verify', ['control' => $first->control_number, 'code' => $code]))
            ->assertOk()
            ->assertSee('This document is valid')
            ->assertSee($first->control_number)
            ->assertSee('Ana R.');
    }

    public function test_print_view_carries_the_control_number_and_verification_code(): void
    {
        $request = $this->approvedRequest();
        $issuance = $this->prepare($request);

        $this->actingAs($this->actor())
            ->get(route('staff.requests.print', $request))
            ->assertOk()
            ->assertSee('Control No. '.$issuance->control_number)
            ->assertSee(DocumentVerification::code($issuance))
            ->assertSee('<svg', false);
    }

    public function test_verification_reports_unknown_and_unverified_documents(): void
    {
        $request = $this->approvedRequest();
        $issuance = $this->prepare($request);

        $this->get(route('public.verify', ['control' => 'BRG-2026-999999', 'code' => 'ABCDEF123456']))
            ->assertOk()
            ->assertSee('No document matches that control number');

        $this->get(route('public.verify', ['control' => $issuance->control_number, 'code' => 'WRONGCODE123']))
            ->assertOk()
            ->assertSee('could not be verified');

        $this->get(route('public.verify', ['control' => $issuance->control_number]))
            ->assertOk()
            ->assertSee('could not be verified');
    }

    public function test_void_and_reissue_keeps_the_old_number_auditable(): void
    {
        $request = $this->approvedRequest();
        $old = $this->prepare($request);

        $this->actingAs($this->actor())
            ->post(route('staff.requests.reissue', $request), ['reason' => 'Wrong middle name printed on the copy'])
            ->assertRedirect();

        $request = $request->fresh();
        $old = $old->fresh();
        $new = $request->issuance;

        $this->assertNotSame($old->control_number, $new->control_number);
        $this->assertNotNull($old->voided_at);
        $this->assertSame($new->id, $old->superseded_by_id);
        $this->assertSame($old->id, $new->reissued_from_id);
        $this->assertSame('ready_for_release', $request->status);
        $this->assertNull($request->released_at);
        $this->assertCount(2, $request->issuances);
        $this->assertDatabaseHas('audit_logs', [
            'document_request_id' => $request->id,
            'action' => 'issuance_reissued',
        ]);

        $this->get(route('public.verify', ['control' => $old->control_number, 'code' => DocumentVerification::code($old)]))
            ->assertOk()
            ->assertSee('This document was voided')
            ->assertSee($new->control_number);

        $this->get(route('public.verify', ['control' => $new->control_number, 'code' => DocumentVerification::code($new)]))
            ->assertOk()
            ->assertSee('This document is valid');
    }

    public function test_reissue_requires_a_reason_and_a_prepared_document(): void
    {
        $pending = DocumentRequest::create([
            'reference' => 'BRG-TEST-'.uniqid(),
            'tracking_token_hash' => hash('sha256', 'token'),
            'document_type_id' => DocumentType::where('is_printable', true)->firstOrFail()->id,
            'source' => 'online',
            'personal_data' => ['first_name' => 'Ana', 'last_name' => 'Reyes', 'date_of_birth' => '1990-02-03', 'address' => 'Purok 2', 'purpose' => 'Employment'],
            'privacy_accepted_at' => now(),
            'status' => 'pending',
        ]);

        $this->actingAs($this->actor())
            ->post(route('staff.requests.reissue', $pending), ['reason' => 'Encoded the wrong resident'])
            ->assertStatus(422);

        $request = $this->approvedRequest();
        $this->prepare($request);

        $this->actingAs($this->actor())
            ->post(route('staff.requests.reissue', $request), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(1, $request->fresh()->issuances()->count());
    }
}
