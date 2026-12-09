<?php

namespace Tests\Feature;

use App\Models\BarangaySetting;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangayWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        BarangaySetting::firstOrFail()->update(['name'=>'Barangay Sample','signatory_name'=>'Authorized Official','accepting_requests'=>true, 'privacy_notice'=>str_repeat('Personal information is processed for the requested barangay document only. ', 4)]);
    }

    public function test_public_can_list_documents_without_signing_in(): void
    {
        $this->get('/')->assertOk()->assertSee('Barangay Clearance');
    }

    public function test_a_resident_can_submit_and_track_a_request_without_an_account(): void
    {
        $type = DocumentType::where('slug','barangay-clearance')->firstOrFail();
        $review = $this->post(route('public.review.store',$type), [
            'first_name'=>'Ava','middle_name'=>'Marie','last_name'=>'Reyes','suffix'=>'Jr.', 'date_of_birth'=>'1990-01-01',
            'civil_status'=>'Single', 'nationality'=>'Filipino',
            'contact_number'=>'09123456789','address'=>'Purok Sample, Barangay Example, City',
            'purpose'=>'Employment requirements','privacy_consent'=>'1',
        ]);
        $review->assertRedirect(route('public.review',$type));
        $this->assertDatabaseCount('document_requests', 0);
        $this->get(route('public.review',$type))->assertOk()->assertSee('Review your information')->assertSee('Filipino')->assertSee(((int) \Carbon\CarbonImmutable::parse('1990-01-01')->diffInYears(today())).' years old');
        $response = $this->post(route('public.submit',$type),['confirm_details'=>'1']);
        $response->assertRedirect();
        $record = DocumentRequest::firstOrFail();
        $this->assertSame('pending',$record->status);
        $this->assertSame('Ava Marie Reyes Jr.',$record->applicantName());
        $this->assertNotNull($record->privacy_accepted_at);
        $this->assertStringNotContainsString('Ava', (string) $record->getRawOriginal('personal_data'));
        $trackingPath = $response->headers->get('Location');
        $this->get($trackingPath)->assertOk()->assertSee($record->reference);
        $this->get(route('public.status',['reference'=>$record->reference,'token'=>str_repeat('x',48)]))->assertNotFound();
    }

    public function test_applicant_cannot_skip_review_and_submit_directly(): void
    {
        $type = DocumentType::where('slug','barangay-clearance')->firstOrFail();
        $this->post(route('public.submit', $type), ['confirm_details' => '1'])
            ->assertRedirect(route('public.form', $type));
        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_review_requires_clearance_fields_and_does_not_store_invalid_data(): void
    {
        $type = DocumentType::where('slug','barangay-clearance')->firstOrFail();
        $this->post(route('public.review.store', $type), [
            'first_name'=>'Ava', 'last_name'=>'Reyes', 'date_of_birth'=>'1990-01-01',
            'civil_status'=>'INVALID', 'nationality'=>'Filipino', 'address'=>'Purok Example City',
            'purpose'=>'Employment', 'privacy_consent'=>'1',
        ])->assertSessionHasErrors(['civil_status']);
        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_public_cannot_open_staff_routes(): void
    {
        $this->get(route('staff.requests.index'))->assertRedirect(route('login'));
    }

    public function test_staff_cannot_manage_other_staff(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.staff'))->assertForbidden();
    }

    public function test_disabled_user_is_blocked_from_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['is_active'=>false]));
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_staff_can_review_and_prepare_an_approved_request(): void
    {
        $user = User::factory()->create();
        $type = DocumentType::where('slug','barangay-clearance')->firstOrFail();
        $record = DocumentRequest::create([
            'reference'=>'BRG-TEST-'.uniqid(),
            'tracking_token_hash'=>hash('sha256','test-token'),
            'document_type_id'=>$type->id,
            'personal_data'=>['first_name'=>'Test','last_name'=>'Applicant','address'=>'Purok 1, Barangay Test','purpose'=>'Employment'],
            'privacy_accepted_at'=>now(),
        ]);
        $this->actingAs($user);
        $this->post(route('staff.requests.status',$record),['status'=>'under_review'])->assertRedirect();
        $record->refresh();
        $response = $this->post(route('staff.requests.status',$record),['status'=>'approved','verified_requirements'=>'1']);
        if ($response->getStatusCode() !== 302) {
            dump($response->getStatusCode());
            dump($response->getContent());
            dump($record->fresh()->status);
        }
        $response->assertRedirect();
        $record->refresh();
        $this->post(route('staff.requests.prepare',$record))->assertRedirect(route('staff.requests.print',$record));
        $this->get(route('staff.requests.print',$record))->assertOk()->assertSee('BARANGAY CLEARANCE');
        $this->post(route('staff.requests.release',$record))->assertRedirect();
        $this->assertSame('released',$record->fresh()->status);
    }

    public function test_cedula_is_only_an_intake_worksheet(): void
    {
        $this->actingAs(User::factory()->create());
        $cedula = DocumentType::where('slug','cedula-preparation')->firstOrFail();
        $this->assertFalse($cedula->is_printable);
        $record = DocumentRequest::create([
            'reference'=>'BRG-TEST-CEDULA','tracking_token_hash'=>hash('sha256','test'),
            'document_type_id'=>$cedula->id,'personal_data'=>['first_name'=>'Test','last_name'=>'Applicant','purpose'=>'Tax'],
            'privacy_accepted_at'=>now(),'status'=>'ready_for_release',
        ]);
        $this->get(route('staff.requests.print',$record))->assertOk()->assertSee('NOT A COMMUNITY TAX CERTIFICATE');
    }
}
