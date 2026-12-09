# Barangay Document System — Integrated Audit and Remediation (v1.5)

**Baseline reviewed:** v1.4 source ZIP supplied earlier in this conversation (Laravel 13, Livewire, SQLite migrations, controllers, Blade templates, CSS, JavaScript, tests). This is a **source/schema audit**, not an inspection of the user's active SQLite file or a production penetration test. The real encrypted request rows and deployed staff sessions were not shared.

## Executive finding

The system has a solid basic MVP workflow, encrypted applicant information, public signup disabled, staff role middleware, public QR landing forms, human review, status logs and controlled print access. The main practical gaps were **dead-end correction requests, mutable issuance content, unsafe self-deletion of official staff accounts, insufficient server-side approval attestation, repeated fields, duplicated query logic, and unbounded staff listing**. The fixes below are implemented in the v1.5 source; runtime verification remains required.

## Findings, risk, and implemented changes

| Priority | Area | Observed in v1.4 | v1.5 change | Evidence / verification |
| --- | --- | --- | --- | --- |
| HIGH | Applicant workflow | A `needs_correction` request instructed applicant to contact barangay; no online correction or re-review route | Authenticated-by-private-token correction -> encrypted draft -> review -> resubmit same reference -> pending + increment revision + status/audit history | `PublicDocumentController`, `routes/web.php`, public form/review/status, `WorkflowReliabilityV15Test` |
| HIGH | Issued document integrity | Print view rendered current template/signatory each time; later edits could rewrite already prepared certificate | Store encrypted **snapshot** when preparation starts, use frozen title/body/footer/signatory in print view. Legacy prepared copies without a snapshot cannot be reconstructed historically | `DocumentRequestController::capturePrintSnapshot`, `document_issuances.snapshot`, tests |
| HIGH | Staff audit integrity | Starter Profile exposed Delete Account; a last admin could delete themself and deletion could destroy actor attribution | Disable self-deletion of official user accounts; administrator can disable access; last active administrator protection is transaction-safe | `DeleteUserForm`, `StaffController`, profile view, tests |
| HIGH | Approval | Browser confirmation alone could be bypassed when approving a request | Server requires explicit verified-requirements acknowledgment; staff UI shows checkbox. Status transitions remain transactional | `updateStatus`, staff request view, tests |
| MEDIUM | Data schema | Few indexes for common status/date queue queries; no request revision counter | Add composite `(status, created_at)` index and `revision_count`. Add encrypted issuance snapshot column | New additive migration `2026_10_15_000003_*` |
| MEDIUM | Database/data-entry consistency | Cedula seeder asked civil status twice (base + `extra.civil_status`) | Remove duplicate from new seeds, ignore legacy duplicate keys in rules/forms/details/print; no destructive data edits | Seeder, form/review/staff/print templates |
| MEDIUM | Request operations | Staff request filters and CSV export duplicated query logic; dates not filterable | Shared filter/query builder, from/to date fields, reset button, consistent CSV filter parameters | `DocumentRequestController`, requests list view |
| MEDIUM | Staff accounts | Unbounded account list and email normalization occurred after validation | Pagination; lowercase email before validation; admin activation/deactivation under DB transaction | `StaffController`, staff list view |
| MEDIUM | Navigation convenience | Dashboard numbers were noninteractive | Linked status cards to pre-filtered queues; added visible “Needs correction” | Dashboard view, supplemental CSS |
| MEDIUM | Secure defaults | `.env.example` had DEBUG=true and plaintext session defaults | `.env.example` uses DEBUG=false and encrypted sessions for **new installations**. Existing `.env` unchanged. | `.env.example` |
| LOW | Visual consistency | No UX message explaining that correction returns request to queue; dense filtering on mobile | Correction notices, revision count, responsive date-filter controls, readable verification checklist | views and `public/css/barangay-workflow-v15.css` |

## Database model review

- `users`: role and activation flags. No public role creation is enabled; admin/employee provisioning remains restricted.
- `barangay_settings`: office settings and QR public URL; public submissions are closed until an authorized user configures the notice and enables service.
- `document_types` + `document_templates`: configuration stored separately; original wording is not certified. Service enablement still requires internal approvals outside software.
- `document_requests`: encrypted JSON applicant data, hashed tracking token, reference unique index, review state and approval/release stamps. **No full resident registry**.
- `request_status_logs`: history of changes including corrected submissions, minimal note storage.
- `document_issuances`: preparation and release tracking, encrypted frozen print snapshot for newly prepared documents.
- `audit_logs`: references, action and non-PII details; administrative screens restricted to admins.

**Migration:** additive, creates no new resident table and does not delete historical rows. Existing issued/prepared records will have `snapshot = NULL` and retain legacy dynamic printing behavior until an approved historical reconstruction policy is implemented.

## Backend/security review

Existing protections retained: CSRF, request throttling, Laravel authentication and email verification, active role middleware, encryption at rest, no-store headers for private pages, private tracking tokens stored as SHA-256 hashes, plain-text-escaped certificate fields, and separate cedula intake mode. v1.5 adds revision authorization checks under row lock and protected account deactivation.

**Important residual risk:** tracking URLs carry private tokens in the path. Treat as credentials; links may appear in browser history, access logs and screenshots. Before production, design a session-based tracking entry and token recovery after verified identity checks. Do not record personal data in audit log details.

## Frontend and operations review

The latest v1.4 shared navigation, adaptive sidebar, accessible focus treatment, light/dark/auto themes, public mobile forms and gradient branding are retained. v1.5 adds status-card drilldowns, correction forms using the same responsive design, explicit staff verification and date filters. The printed forms remain browser print / Save as PDF, not a government-certified digitally signed PDF.

## Remaining production-readiness backlog (not claimed as finished)

1. Obtain **barangay-approved** certificates, signatory/seal/serial rules, applicable fees and treasury workflow approval. Cedula issuance remains only intake.
2. Set up a permanent HTTPS domain, reliable hosting and a production database. Temporary Quick Tunnels are not production hosting.
3. Specify retention and secure deletion policy, conduct a privacy impact assessment, ensure backups are encrypted, and rehearse disaster recovery.
4. Implement a verified tracking-token recovery workflow and consider moving private tokens out of URLs.
5. Add SMS/email only after a privacy-approved messaging provider and opt-in. No such integrations are claimed.
6. Run independent penetration tests, network/rate limiting checks, and supervised staff/phone acceptance tests with approved dummy data.
7. Complete template version approvals and validation for each real barangay-issued document. Snapshots protect later reprints, but original legal approval remains a human process.
8. Implement production-grade receipt/serial management only after the barangay supplies its rules.

## Validation scope and limits

The source-level PHP and JS checks, CSS parser and ZIP integrity checks were performed when packaging. **Composer dependencies, SQLite PHP extension and a complete browser-to-database environment were unavailable in the build container.** The new PHPUnit regression tests are included but should be run with `php artisan test` on the user's Windows installation. Passing syntax checks does not establish end-to-end readiness.
