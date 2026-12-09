<?php

namespace Tests\Feature;

use App\Livewire\Settings\DeleteUserForm;
use App\Models\BarangaySetting;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkflowReliabilityV15Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        BarangaySetting::firstOrFail()->update([
            'name'=>'Test Barangay', 'signatory_name'=>'Authorized Officer',
            'privacy_notice'=>str_repeat('This is an authorized test privacy notice. ', 5),
            'accepting_requests'=>true,
        ]);
    }

    private function sampleRequest(string $status = 'pending'): array
    {
        $token = str_repeat('s', 48);
        $type = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $record = DocumentRequest::create([
            'reference'=>'BRG-TEST-V15', 'tracking_token_hash'=>hash('sha256', $token),
            'document_type_id'=>$type->id, 'status'=>$status,
            'personal_data'=>[
                'first_name'=>'Maya','last_name'=>'Santos','date_of_birth'=>'1995-06-01',
                'civil_status'=>'Single','nationality'=>'Filipino',
                'address'=>'Purok Sample, Barangay Testing, City', 'purpose'=>'Employment',
            ], 'privacy_accepted_at'=>now(),
        ]);
        return [$record, $token];
    }

    public function test_public_correction_requires_private_tracking_code_and_status(): void
    {
        [$record,$token] = $this->sampleRequest('needs_correction');
        $this->get(route('public.correction.form', ['reference'=>$record->reference,'token'=>str_repeat('x',48)]))->assertNotFound();
        $this->get(route('public.correction.form', ['reference'=>$record->reference,'token'=>$token]))
            ->assertOk()->assertSee('Correct');
        $record->update(['status'=>'approved']);
        $this->get(route('public.correction.form', ['reference'=>$record->reference,'token'=>$token]))->assertStatus(409);
    }

    public function test_resident_can_review_and_resubmit_corrected_data_without_creating_another_request(): void
    {
        [$record,$token] = $this->sampleRequest('needs_correction');
        $params = ['reference'=>$record->reference,'token'=>$token];
        $payload = [
            'first_name'=>'Maya', 'last_name'=>'Reyes', 'date_of_birth'=>'1995-06-01',
            'civil_status'=>'Single', 'nationality'=>'Filipino',
            'address'=>'Purok Sample, Barangay Testing, City', 'purpose'=>'Employment',
            'privacy_consent'=>'1',
        ];
        $this->post(route('public.correction.review.store', $params), $payload)
            ->assertRedirect(route('public.correction.review', $params));
        $this->assertSame('Santos', $record->fresh()->personal_data['last_name']);
        $this->get(route('public.correction.review', $params))->assertOk()->assertSee('Reyes');
        $this->post(route('public.correction.submit', $params), ['confirm_details'=>'1'])
            ->assertRedirect(route('public.status', $params));
        $this->assertDatabaseCount('document_requests', 1);
        $this->assertSame('pending', $record->fresh()->status);
        $this->assertSame('Reyes', $record->fresh()->personal_data['last_name']);
        $this->assertSame(1, $record->fresh()->revision_count);
        $this->assertDatabaseHas('request_status_logs', [
            'document_request_id'=>$record->id,
            'from_status'=>'needs_correction', 'to_status'=>'pending',
        ]);
        $this->post(route('public.correction.submit', $params), ['confirm_details'=>'1'])->assertStatus(409);
    }

    public function test_approval_requires_server_side_verification_checkbox(): void
    {
        [$record] = $this->sampleRequest('under_review');
        $this->actingAs(User::factory()->create());
        $this->post(route('staff.requests.status', $record), ['status'=>'approved'])
            ->assertSessionHasErrors('verified_requirements');
        $this->assertSame('under_review', $record->fresh()->status);
        $this->post(route('staff.requests.status', $record), [
            'status'=>'approved', 'verified_requirements'=>'1',
        ])->assertRedirect();
        $this->assertSame('approved', $record->fresh()->status);
    }

    public function test_prepared_print_stays_unchanged_after_template_and_signatory_edits(): void
    {
        [$record] = $this->sampleRequest('approved');
        $this->actingAs(User::factory()->create());
        $type = $record->type;
        $type->template->update(['body'=>'First authorized text for {{name}}.']);
        $this->post(route('staff.requests.prepare',$record))->assertRedirect();
        $this->assertNotNull($record->fresh()->issuance->snapshot);
        $type->template->update(['body'=>'CHANGED AFTER PREPARATION for {{name}}.']);
        BarangaySetting::firstOrFail()->update(['signatory_name'=>'New Officer']);
        $this->get(route('staff.requests.print', $record))->assertOk()
            ->assertSee('First authorized text for Maya Santos')
            ->assertDontSee('CHANGED AFTER PREPARATION')
            ->assertSee('Authorized Officer')->assertDontSee('New Officer');
    }

    public function test_last_active_administrator_cannot_delete_their_login(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $this->actingAs($admin);
        Livewire::test(DeleteUserForm::class)->set('password', 'password')->call('deleteUser')
            ->assertHasErrors('password');
        $this->assertNotNull($admin->fresh());
    }

    public function test_staff_filters_queued_requests_by_date_without_exporting_private_data(): void
    {
        [$record] = $this->sampleRequest('pending');
        $this->actingAs(User::factory()->create());
        $this->get(route('staff.requests.index', ['from'=>today()->toDateString(), 'status'=>'pending']))
            ->assertOk()->assertSee($record->reference);
        $this->get(route('staff.requests.index', ['to'=>today()->subDays(3)->toDateString()]))
            ->assertOk()->assertDontSee($record->reference);
    }
}
