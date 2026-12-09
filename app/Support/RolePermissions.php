<?php

namespace App\Support;

/**
 * Single source of truth for back-office abilities.
 *
 * Roles: administrator (full control), secretary (registry + issuance),
 * treasurer (viewing requests/permits/reports for fees), clerk (front desk
 * encoding), lupon (registry lookup for case parties) and the legacy
 * generic "staff" role which keeps the pre-RBAC baseline.
 */
class RolePermissions
{
    public const MATRIX = [
        // Configuration and accountability.
        'manage-settings' => ['admin'],
        'manage-users' => ['admin'],
        'manage-templates' => ['admin'],
        'view-audit' => ['admin'],

        // Data privacy (RA 10173). Everyone who handles registry data can read the
        // notice/DPO/retention page; publishing notices, designating the DPO and
        // exporting or erasing a resident's data are administrator-only.
        'privacy.view' => ['admin', 'secretary'],
        'privacy.manage' => ['admin'],

        // Resident & household registry (RBI): personal data. The legacy generic
        // "staff" role deliberately stays out of it, as before this module existed.
        'registry.view' => ['admin', 'secretary', 'clerk', 'lupon'],
        'registry.manage' => ['admin', 'secretary', 'clerk'],

        // Document requests: queue, workflow and issuance.
        'requests.view' => ['admin', 'secretary', 'clerk', 'treasurer', 'staff'],
        'requests.manage' => ['admin', 'secretary', 'clerk', 'staff'],
        'requests.create' => ['admin', 'secretary', 'clerk', 'staff'],

        // Katarungang Pambarangay / blotter. Confidential: no generic staff, clerk or treasurer.
        'blotter.view' => ['admin', 'secretary', 'lupon'],
        'blotter.manage' => ['admin', 'secretary', 'lupon'],

        // Treasury: fees, official receipts, waivers and daily collections.
        'treasury.view' => ['admin', 'treasurer', 'secretary'],
        'treasury.manage' => ['admin', 'treasurer'],

        // Business permits.
        'permits.view' => ['admin', 'secretary', 'treasurer', 'staff'],
        'permits.manage' => ['admin', 'secretary', 'treasurer', 'staff'],

        // Reporting and public QR posters. Seeing a poster is separate from
        // changing the saved public address, which writes the official intake URL.
        'reports.view' => ['admin', 'secretary', 'treasurer', 'staff'],
        'qr.view' => ['admin', 'secretary', 'clerk', 'staff'],
        'qr.manage' => ['admin'],
    ];

    /** @return list<string> */
    public static function rolesFor(string $ability): array
    {
        return self::MATRIX[$ability] ?? [];
    }

    public static function allows(string $role, string $ability): bool
    {
        return in_array($role, self::rolesFor($ability), true);
    }
}
