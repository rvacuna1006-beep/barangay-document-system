# Implementation inventory and verification

### Core changes

- Laravel 13 Livewire starter authentication retained, self registration disabled.
- Staff and administrator roles with active-account checking, admin interactive setup command.
- SQLite/Postgres-compatible schema for service types, templates, request records, encrypted application data, status logs, issuance logs, administrative settings and audit entries.
- Mobile public service directory, type-specific application forms, explicit privacy acknowledgement, request submission, private tracking code.
- Staff dashboard, queue, reference/status/type search, review, correction/reject notes, approve, print-preparation, release flow.
- Text-only certificate template editing, approved signatory placeholders, A4 print layouts and browser PDF saving.
- Cedula preparation-only worksheet distinguished from official CTC.
- Administrator staff account provisioning/deactivation, service enable/disable, additional draft document type creation, barangay settings.
- QR poster view using locally bundled npm qrcode-generator (run `npm install`, `npm run build`; use real HTTPS host, not localhost).
- Public intake disabled until admin explicitly configures it.
- PHPUnit feature tests for resident flow, encrypted data, roles, staff workflow and cedula restriction; existing class-style PHPUnit tests preserved.

### Tested by package authoring environment

- PHP syntax (`php -l`): PASS across all PHP files.
- JSON syntactic validity: PASS.
- JavaScript source syntax (Node `--check`): PASS.
- Composer installation: NOT RUN (Composer not installed in authoring environment).
- Runtime migrations and PHPUnit: NOT RUN (Composer/vendor and PHP SQLite extensions unavailable).
- npm package installation and QR scanning: NOT RUN (network unavailable in build environment).
- A4 template printer proof on a real barangay approved form: NOT DONE (no official template supplied).

### Technical exclusions / decisions

- No fake signatories, seals or authorized government layouts.
- No server-generated PDF or third-party QR verification of issued documents; browser Print/Save as PDF only.
- No official Cedula issuance, automated fee collection, or business permit clearance issuance.
- No resident census or registry, payments, push notifications, phone verification, ID upload, or online editing of submissions.
- No packaged PHP vendor files, node_modules, local .env, log, or database data.
- PHP dependency reconciled from interrupted Pest 5.3 installation to class-based PHPUnit, which matches original test styles and lock file contents; run Composer on the user's machine.
