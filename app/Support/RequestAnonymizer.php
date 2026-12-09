<?php

namespace App\Support;

use App\Models\DocumentRequest;

/**
 * Removes personal data from a request while keeping the operational record
 * (reference, document type, status, dates) that accountability requires.
 */
class RequestAnonymizer
{
    public static function scrub(DocumentRequest $request): void
    {
        $request->personal_data = [
            'anonymized' => true,
            'anonymized_at' => now()->toIso8601String(),
            'note' => 'Personal data erased under RA 10173 s.16(e).',
        ];
        $request->staff_note = null;
        $request->rejection_reason = null;
        // The tracking credential must not survive erasure.
        $request->tracking_token = null;
        $request->saveQuietly();

        // Timeline notes can quote applicant details; the status and time remain.
        $request->statusLogs()->update(['note' => null]);

        // Redact every copy, including voided ones and their replacement.
        foreach ($request->issuances()->get() as $issuance) {
            $snapshot = $issuance->snapshot ?? [];
            $snapshot['body'] = '[Document text withheld: personal data was erased at the data subject\'s request.]';
            $snapshot['footer'] = '';
            $issuance->snapshot = $snapshot;
            $issuance->saveQuietly();
        }
    }
}
