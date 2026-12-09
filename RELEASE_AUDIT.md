# End-to-end technical audit and v1.1 improvements

## Scope

The inspected baseline was the provided Laravel 13 + Livewire Barangay Document Request system, combined with all source-code patches previously issued: clearance three-step form, settings validation feedback, staff name simplification, QR generation updates, and Cloudflare/mobile CSS fixes. **No live access to the user's running computer, `.env`, database, or Cloudflare processes was available.**

## Problems found and changes made

| Severity | Area | Finding | Resolution in v1.1 |
|---|---|---|---|
| High | QR links | Generated QR URL relied on current localhost or manually retyped public domain | Persisted administrator-managed `qr_public_url` setting; automatic PowerShell tunnel URL capture; displayed and encoded exact target; browser-origin detection; staff can reuse saved link |
| High | Admin login | Fortify public registration disabled but login view referenced non-existent `register` route | Removed broken public registration link while keeping administrator-created staff accounts |
| High | Maintenance/data | Frequent patch ZIP replacement risk to SQLite, `.env`, Composer/npm lockfiles | Consolidated one source upgrade excluding secrets/databases and **stale Vite+ package lock**, plus preservation/migration instructions |
| Medium | Mobile layout | iPhone public form previously loaded without CSS via proxy; horizontal collapse reported | Kept relative-origin stylesheet and trusted loopback proxy handling; added responsive layout and 16px mobile form controls |
| Medium | Staff UI | Navigation and filtering cramped on smaller screens | Responsive CSS, improved tables, touch targets, reduced-motion and focus states, skip links |
| Medium | Applicant records | Duplicate name component breakdown when full name was available | Staff view shows full name once; form still collects precise name components for print data |
| Medium | Reporting | Only dashboard counts and list; no operational summaries | Staff reports with 7/30/90-day volume, service counts and open-backlog indicator; no applicant PII |
| Medium | Accountability | Audit logs stored but inaccessible from UI | Admin-only Activity Log with actor, reference and event timestamp |
| Medium | Requests data export | No simple operational report | CSV summary export (reference, service, status and dates only) with CSV formula-injection protection and audit event |
| Medium | Data privacy | PII pages may remain in browser caches | Staff route response headers now `Cache-Control: private, no-store`; robots blocked; public review/status were already private |
| Medium | Tracking links | Status page could copy absolute local URL behind a tunnel | Private status link now assembled using the actual browser origin, without exposing applicant fields |
| Low | QR readability | Scan success depended on correct target and image presentation | Explicit QR payload URL under image, quiet zone, disabled print until QR render completes |
| Low | Print | Reopening print/preparation action could increment print counter | Added "open prepared document" action without recounting preparation |
| Low | Trend visibility | No recent intake trend | Seven-day native CSS bar chart; no added chart library |
| Low | Tests | No verification of new QR persistence, audit log and exports | Added PHPUnit feature tests for URL validation, admin role gating, export privacy, disabled registration |

## Existing strengths preserved

- Public residents do not need accounts.
- Form → encrypted session draft → review → final submit → private tracking token.
- Applicant information is encrypted at rest in the database using Laravel's encrypted cast.
- Administrative settings protect public intake; enabling requests requires signatory and customized privacy notice.
- Staff approval is separate from document printing and release, with immutable history actions recorded.
- Only staff and admins can access the dashboard; only admins can manage staff, templates, and settings.
- Cedula is an intake worksheet, not a fabricated official certificate.

## Limitations / risks still requiring real deployment decisions

1. The `trycloudflare.com` Quick Tunnel domain changes on restart and is not reliable for permanently printed QR codes. A fixed domain plus a named Cloudflare Tunnel or production hosting is needed.
2. Browser **Print / Save as PDF** uses the barangay-approved template; it does not produce signed or legally authoritative official documents by itself. The barangay must supply blank approved forms, authorized signatories and release/fee procedures.
3. `needs_correction` status currently instructs residents to contact the barangay; self-service corrections and notifications have NOT been implemented, to keep the agreed MVP scope.
4. The starter application's initial privacy notice is explicitly a placeholder. It must be replaced and approved before using real information. A formal retention/deletion policy and privacy impact assessment are required for production.
5. SQLite is adequate for demonstration; production concurrency, backups, and multi-user reliability need further planning (PostgreSQL recommended).
6. Automated QR URL saves run from a local CLI where the operator already has server and database access. They are an operator convenience and not a public URL-discovery service.
7. PHP files and JavaScript files passed static syntax checks; **full Laravel tests, browser/screenshot tests, and npm vulnerability audit must be run on the user's local dependency installation** before treating this as deployment-ready.
8. The pre-existing Composer lock can be out of sync with requirements and should be reconciled carefully on a compatible PHP version after backing up, rather than replaced blindly.

## Validation in this build

- PHP 8.4 syntax checks run against application, migration, seed, tests and route files.
- Node JavaScript syntax check run for QR generator.
- QR target path inspected to ensure it is `/request/{slug}` and does not encode applicant data, credentials or private tracking tokens.
- Migration verified additive (`qr_public_url` nullable only; no destructive changes).
- Final ZIP integrity verified and extracted tree checked for `.env`, SQLite, vendor, node_modules, stale npm lock, and temporary artifacts.
