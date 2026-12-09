<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsolidatedReleaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function loginAs(string $role = 'admin'): User
    {
        $staff = User::factory()->create(['role' => $role, 'is_active' => true, 'email_verified_at' => now()]);
        $this->actingAs($staff);
        return $staff;
    }

    public function test_admin_can_save_and_reuse_public_qr_url(): void
    {
        $this->loginAs();
        $this->post(route('admin.qr-address.update'), [
            'qr_public_url'=>'https://clearance.example.org',
        ])->assertRedirect(route('staff.qr', [], false));
        $this->assertSame('https://clearance.example.org', BarangaySetting::firstOrFail()->fresh()->qr_public_url);
        $this->get(route('staff.qr'))->assertOk()->assertSee('https://clearance.example.org');
    }

    public function test_qr_address_rejects_http_and_extra_paths(): void
    {
        $this->loginAs();
        foreach (['http://sample.example.org','https://sample.example.org/admin','https://sample.example.org/?password=test'] as $url) {
            $this->post(route('admin.qr-address.update'),['qr_public_url'=>$url])->assertSessionHasErrors('qr_public_url');
        }
        $this->assertNull(BarangaySetting::firstOrFail()->fresh()->qr_public_url);
    }

    public function test_staff_cannot_change_public_qr_url_or_see_audit_logs(): void
    {
        $this->loginAs('staff');
        $this->post(route('admin.qr-address.update'),['qr_public_url'=>'https://example.org'])->assertForbidden();
        $this->get(route('admin.audit-logs'))->assertForbidden();
        $this->get(route('staff.qr'))->assertOk();
    }

    public function test_admin_can_view_audit_events_without_applicant_data(): void
    {
        $admin = $this->loginAs();
        AuditLog::create(['user_id'=>$admin->id, 'action'=>'settings_updated']);
        $this->get(route('admin.audit-logs'))->assertOk()->assertSee('Settings Updated');
    }

    public function test_export_has_operational_columns_not_private_applicant_fields(): void
    {
        $this->loginAs('staff');
        $type = DocumentType::where('slug','barangay-clearance')->firstOrFail();
        DocumentRequest::create([
            'reference'=>'BRG-EXPORT-0001','tracking_token_hash'=>hash('sha256','test'),
            'document_type_id'=>$type->id, 'personal_data'=>['first_name'=>'PRIVATE-NAME','last_name'=>'CONFIDENTIAL'],
            'privacy_accepted_at'=>now(),
        ]);
        $response = $this->get(route('staff.requests.export'));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $contents = $response->streamedContent();
        $this->assertStringContainsString('BRG-EXPORT-0001', $contents);
        $this->assertStringNotContainsString('PRIVATE-NAME', $contents);
    }

    public function test_login_page_works_without_public_registration_route(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Sign up');
    }
}
