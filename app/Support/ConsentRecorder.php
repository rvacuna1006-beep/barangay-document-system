<?php

namespace App\Support;

use App\Models\BarangaySetting;
use App\Models\ConsentRecord;
use App\Models\PrivacyNoticeVersion;

/**
 * Single place that writes to the consent ledger, so every channel records the
 * same evidence: exact notice wording (hash), version, time, source and purpose.
 */
class ConsentRecorder
{
    /**
     * @param  array{subject_name:string, source:string, purpose?:string|null, resident_id?:int|null, document_request_id?:int|null, subject_contact?:string|null, subject_email?:string|null, recorded_by?:int|null, notes?:string|null}  $subject
     */
    public static function record(array $subject): ConsentRecord
    {
        $notice = PrivacyNoticeVersion::current();

        return ConsentRecord::create(array_merge([
            'privacy_notice_version_id' => $notice?->id,
            'notice_hash' => $notice?->content_hash
                ?? hash('sha256', (string) BarangaySetting::current()->privacy_notice),
            'lawful_basis' => 'Consent (RA 10173 s.12(a))',
            'granted_at' => now(),
        ], $subject));
    }
}
