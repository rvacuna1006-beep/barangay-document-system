<?php

/*
|--------------------------------------------------------------------------
| Data privacy (RA 10173) retention schedule
|--------------------------------------------------------------------------
|
| Every period here is the maximum time personal data is kept for its
| purpose. `php artisan barangay:privacy:purge` enforces them; the schedule
| runs it on the first day of each month. Blotter/KP records and business
| permits are legal records and are deliberately never purged here.
|
*/

return [
    // Deleting released requests requires a report on activity; anonymise the
    // applicant data but keep the issuance metadata for accountability.
    'released_request_years' => (int) env('PRIVACY_RELEASED_YEARS', 5),

    // Rejected or voided requests have no ongoing purpose: delete them entirely.
    'closed_request_months' => (int) env('PRIVACY_CLOSED_MONTHS', 12),

    // Proof of consent is kept for as long as processing could be questioned.
    'consent_years' => (int) env('PRIVACY_CONSENT_YEARS', 5),

    // Operational accountability trail.
    'audit_log_years' => (int) env('PRIVACY_AUDIT_YEARS', 5),

    // Automated deletion on the first of the month. Set false to require a
    // manual `barangay:privacy:purge --force` after reviewing the dry run.
    'automated_purge' => (bool) env('PRIVACY_AUTOMATED_PURGE', true),

    // Service standard for responding to a data-subject request.
    'dsar_response_days' => (int) env('PRIVACY_DSAR_DAYS', 15),
];
