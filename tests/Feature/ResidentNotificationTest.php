<?php

namespace Tests\Feature;

use App\Jobs\SendResidentStatusNotification;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\User;
use App\Support\ResidentNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResidentNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeRequest(array $overrides = []): DocumentRequest
    {
        $token = Str::random(48);
        $type = DocumentType::query()->firstOrFail();

        return DocumentRequest::create(array_merge([
            'reference' => 'BRG-NOTIFY-'.Str::upper(Str::random(8)),
            'tracking_token_hash' => hash('sha256', $token),
            'tracking_token' => $token,
            'document_type_id' => $type->id,
            'source' => 'online',
            'personal_data' => [
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'contact_number' => '0917 123 4567',
                'email' => 'ana@example.test',
            ],
            'privacy_accepted_at' => now(),
            'status' => 'pending',
        ], $overrides));
    }

    public function test_status_change_queues_sms_and_email_notifications_after_commit(): void
    {
        Queue::fake();

        $request = $this->makeRequest();
        $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

        $this->actingAs($secretary)
            ->post(route('staff.requests.status', $request), [
                'status' => 'needs_correction',
                'note' => 'Please upload a clearer proof of address.',
            ])
            ->assertRedirect();

        Queue::assertPushed(SendResidentStatusNotification::class, fn ($job) => $job->requestId === $request->id
            && $job->status === 'needs_correction'
            && $job->channel === 'sms'
            && str_contains((string) $job->note, 'clearer proof'));

        Queue::assertPushed(SendResidentStatusNotification::class, fn ($job) => $job->requestId === $request->id
            && $job->status === 'needs_correction'
            && $job->channel === 'email');
    }

    public function test_ready_for_release_sms_contains_the_private_tracking_link(): void
    {
        config([
            'services.brevo.key' => 'test-key',
            'services.brevo.sms_sender' => 'BARANGAY',
        ]);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'abc'], 201)]);

        $request = $this->makeRequest(['status' => 'ready_for_release']);
        $expectedLink = route('public.status', [
            'reference' => $request->reference,
            'token' => $request->tracking_token,
        ]);

        (new SendResidentStatusNotification($request->id, 'ready_for_release', 'sms'))->handle();

        Http::assertSent(fn ($http) => str_contains($http->url(), '/v3/transactionalSMS/send')
            && $http['recipient'] === '+639171234567'
            && str_contains($http['content'], 'ready for release')
            && str_contains($http['content'], $expectedLink)
            && str_contains($http['content'], $request->reference));

        $this->assertDatabaseHas('audit_logs', [
            'document_request_id' => $request->id,
            'action' => 'resident_notification_sent',
        ]);
    }

    public function test_correction_email_uses_the_correction_link_and_reason(): void
    {
        config([
            'services.brevo.key' => 'test-key',
            'services.brevo.from_address' => 'barangay@example.test',
            'services.brevo.from_name' => 'Barangay Office',
        ]);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'abc'], 201)]);

        $request = $this->makeRequest();
        $expectedLink = route('public.correction.form', [
            'reference' => $request->reference,
            'token' => $request->tracking_token,
        ]);

        (new SendResidentStatusNotification(
            $request->id,
            'needs_correction',
            'email',
            'Please upload a clearer proof of address.',
        ))->handle();

        Http::assertSent(fn ($http) => str_contains($http->url(), '/v3/smtp/email')
            && $http['to'][0]['email'] === 'ana@example.test'
            && str_contains($http['textContent'], $expectedLink)
            && str_contains($http['textContent'], 'clearer proof of address'));

        $this->assertStringContainsString($expectedLink, ResidentNotification::message(
            $request,
            'needs_correction',
            'Please upload a clearer proof of address.',
        ));
    }

    public function test_phone_numbers_are_normalized_for_brevo(): void
    {
        $this->assertSame('+639171234567', ResidentNotification::normalizePhone('0917 123 4567'));
        $this->assertSame('+639171234567', ResidentNotification::normalizePhone('+63 917 123 4567'));
        $this->assertSame('+639171234567', ResidentNotification::normalizePhone('9171234567'));
        $this->assertNull(ResidentNotification::normalizePhone('12345'));
    }
}