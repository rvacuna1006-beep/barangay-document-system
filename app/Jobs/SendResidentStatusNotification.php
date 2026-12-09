<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\NotificationDelivery;
use App\Support\ResidentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendResidentStatusNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public int $requestId,
        public string $status,
        public string $channel,
        public ?string $note = null,
    ) {}

    public function handle(): void
    {
        if (! config('resident_notifications.enabled')) {
            $this->recordDelivery('skipped', 'Resident notifications are disabled.');
            return;
        }

        $record = DocumentRequest::with(['type', 'resident'])->find($this->requestId);

        if (! $record) {
            return;
        }

        $recipient = ResidentNotification::contact($record, $this->channel);

        if (! $recipient) {
            Log::info('Resident notification skipped: no usable contact.', [
                'document_request_id' => $record->id,
                'status' => $this->status,
                'channel' => $this->channel,
            ]);

            $this->recordDelivery('skipped', 'No usable contact for this channel.', null, now());

            return;
        }

        $apiKey = config('services.brevo.key');

        if (! is_string($apiKey) || $apiKey === '') {
            Log::warning('Resident notification skipped: Brevo API key is not configured.', [
                'document_request_id' => $record->id,
                'channel' => $this->channel,
            ]);

            $this->recordDelivery('skipped', 'Brevo API key is not configured.', null, now());

            return;
        }

        $message = ResidentNotification::message($record, $this->status, $this->note);

        $response = $this->channel === 'sms'
            ? $this->sendSms($apiKey, $recipient, $message, $record)
            : $this->sendEmail($apiKey, $recipient, $record, $message);

        if ($response->failed()) {
            $reason = 'Brevo delivery failed with HTTP '.$response->status().'.';
            $this->recordDelivery('failed', $reason, null, now());
            throw new \RuntimeException($reason);
        }

        $this->recordDelivery('sent', null, $response->json('messageId'), now());

        AuditLog::create([
            'document_request_id' => $record->id,
            'action' => 'resident_notification_sent',
            'details' => [
                'channel' => $this->channel,
                'status' => $this->status,
            ],
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        $this->recordDelivery('failed', $exception->getMessage(), null, now());
    }

    private function recordDelivery(string $deliveryStatus, ?string $reason, ?string $providerMessageId = null, mixed $timestamp = null): void
    {
        if (! DocumentRequest::query()->whereKey($this->requestId)->exists()) {
            return;
        }

        $timestamp = $timestamp ?? now();

        $attributes = [
            'document_request_id' => $this->requestId,
            'channel' => $this->channel,
            'request_status' => $this->status,
            'status' => $deliveryStatus,
            'delivery_status' => $deliveryStatus,
            'result' => $deliveryStatus,
            'outcome' => $deliveryStatus,
            'state' => $deliveryStatus,
            'trigger_status' => $this->status,
            'message_status' => $this->status,
            'reason' => $reason,
            'error' => $reason,
            'skip_reason' => $deliveryStatus === 'skipped' ? $reason : null,
            'failure_reason' => $deliveryStatus === 'failed' ? $reason : null,
            'provider_message_id' => $providerMessageId,
            'attempted_at' => $timestamp,
            'sent_at' => $deliveryStatus === 'sent' ? $timestamp : null,
            'failed_at' => $deliveryStatus === 'failed' ? $timestamp : null,
            'skipped_at' => $deliveryStatus === 'skipped' ? $timestamp : null,
        ];

        NotificationDelivery::updateOrCreate(
            [
                'document_request_id' => $this->requestId,
                'channel' => $this->channel,
                'request_status' => $this->status,
            ],
            $attributes,
        );
    }

    private function sendSms(string $apiKey, string $recipient, string $message, DocumentRequest $record): \Illuminate\Http\Client\Response
    {
        return Http::withHeaders([
            'api-key' => $apiKey,
            'accept' => 'application/json',
        ])->timeout(10)->post('https://api.brevo.com/v3/transactionalSMS/send', [
            'sender' => (string) config('services.brevo.sms_sender', 'BARANGAY'),
            'recipient' => $recipient,
            'content' => $message,
            'type' => 'transactional',
            'tag' => 'request-'.$record->reference,
        ]);
    }

    private function sendEmail(string $apiKey, string $recipient, DocumentRequest $record, string $message): \Illuminate\Http\Client\Response
    {
        $fromAddress = (string) (config('services.brevo.from_address') ?: config('mail.from.address'));
        $fromName = (string) (config('services.brevo.from_name') ?: config('mail.from.name'));

        return Http::withHeaders([
            'api-key' => $apiKey,
            'accept' => 'application/json',
        ])->timeout(10)->post('https://api.brevo.com/v3/smtp/email', [
            'sender' => ['email' => $fromAddress, 'name' => $fromName],
            'to' => [['email' => $recipient]],
            'subject' => ResidentNotification::subject($record, $this->status),
            'textContent' => $message,
        ]);
    }
}