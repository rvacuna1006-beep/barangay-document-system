<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Support\Treasury;

/**
 * Builds the resident-facing status message and resolves the contact point
 * without ever writing a phone number or email address to the audit trail.
 */
class ResidentNotification
{
    public static function contact(DocumentRequest $record, string $channel): ?string
    {
        $data = $record->personal_data;
        $data = is_array($data) ? $data : [];

        if ($channel === 'sms') {
            $number = array_key_exists('contact_number', $data) && is_string($data['contact_number'])
                ? $data['contact_number']
                : null;

            if ($number === null) {
                $residentNumber = $record->resident?->contact_number;
                $number = is_string($residentNumber) ? $residentNumber : null;
            }

            return self::normalizePhone($number);
        }

        $email = array_key_exists('email', $data) && is_string($data['email'])
            ? $data['email']
            : null;

        if ($email === null) {
            $residentEmail = $record->resident?->email;
            $email = is_string($residentEmail) ? $residentEmail : null;
        }

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public static function subject(DocumentRequest $record, string $status): string
    {
        $label = $record->type instanceof DocumentType && is_string($record->type->name)
            ? $record->type->name
            : 'Document request';

        return match ($status) {
            'ready_for_release' => $label.' is ready for release — '.$record->reference,
            'needs_correction' => 'Action needed: correct your '.$label.' request',
            default => $label.' status update — '.$record->reference,
        };
    }

    public static function message(DocumentRequest $record, string $status, ?string $note = null): string
    {
        $data = is_array($record->personal_data) ? $record->personal_data : [];
        $firstName = array_key_exists('first_name', $data) && is_string($data['first_name'])
            ? trim($data['first_name'])
            : '';
        $name = $firstName !== '' ? $firstName : 'Resident';
        $label = $record->type instanceof DocumentType && is_string($record->type->name)
            ? $record->type->name
            : 'document request';
        $link = self::trackingUrl($record, $status);

        $text = match ($status) {
            'needs_correction' => "Hi {$name}, your {$label} request {$record->reference} needs correction. Please review and resubmit it here: {$link}",
            'ready_for_release' => "Hi {$name}, your {$label} request {$record->reference} is ready for release. ".self::paymentLine($record)." View the claim details here: {$link}",
            'approved' => "Hi {$name}, your {$label} request {$record->reference} was approved. Track it here: {$link}",
            'released' => "Hi {$name}, your {$label} request {$record->reference} was released. View the record here: {$link}",
            'rejected' => "Hi {$name}, your {$label} request {$record->reference} was not approved. View the details here: {$link}",
            default => "Hi {$name}, your {$label} request {$record->reference} is now under review. Track it here: {$link}",
        };

        if ($note !== null && trim($note) !== '' && in_array($status, ['needs_correction', 'rejected'], true)) {
            $text .= ' Note: '.trim($note);
        }

        return $text;
    }

    public static function trackingUrl(DocumentRequest $record, string $status): string
    {
        if (! is_string($record->tracking_token) || $record->tracking_token === '') {
            return route('public.track');
        }

        if ($status === 'needs_correction') {
            return route('public.correction.form', [
                'reference' => $record->reference,
                'token' => $record->tracking_token,
            ]);
        }

        return route('public.status', [
            'reference' => $record->reference,
            'token' => $record->tracking_token,
        ]);
    }

    /** The payment line a resident needs when claiming a ready document. */
    public static function paymentLine(DocumentRequest $record): string
    {
        $balance = Treasury::balance($record);

        if ($balance === null || $balance <= 0) {
            return 'No payment due.';
        }

        return 'Outstanding balance: PHP '.number_format($balance, 2).'.';
    }

    /** Convert common Philippine formats to the E.164 number Brevo expects. */
    public static function normalizePhone(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '63'.substr($digits, 1);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '63'.$digits;
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return '+'.$digits;
    }
}
