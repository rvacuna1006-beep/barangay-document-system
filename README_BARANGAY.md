# Barangay Document Request & Printing — Version 1.5

This project extends the **provided Laravel 13 Livewire starter kit**. It is a **prototype/MVP**, not a certified government issuance system. Review the privacy notice, approved templates, statutory fees, delegated authority, document signatories, and retention requirements with the barangay before receiving real applications.

## Included and not included

**Included:** public document selection, mobile application forms, four seeded request types plus admin-created draft document services, privacy acknowledgment, encrypted applicant data, rate-limited submissions, private reference + tracking code, staff dashboard/filters, review/approve/correction/reject workflow, status history, template editor, barangay details, admin-created staff users, access control, QR posters generated locally by browser JS, print-ready official-template *drafts*, browser print / Save as PDF, cedula intake worksheet, preparation and release record, audit logs.

**Not included:** full resident registry, household and census, online payments, automatic SMS or email notifications, electronic signatures, verified identity service, automated certificate validity checks, official cedula issuance, business-permit clearance issuance, server-generated PDF files, live queue updates, automated backups/retention. Document fees and claim/pickup are handled manually. Staff must review legal requirements and any required identification in person.

## Installation on Windows (PowerShell)

1. Ensure `php -v` is **PHP 8.4.0 or later**, Node.js/npm and Composer are installed. Your old XAMPP PHP 8.2 must not take priority:
   ```powershell
   $env:PATH = "C:\Users\ACER\.config\herd-lite\bin;$env:PATH"
   php -v
   ```
   If your PHP is 8.4.0, the project uses **PHPUnit** instead of the incompletely installed Pest 5.3 to avoid its reported PHP >=8.4.1 dependency issue. Existing tests in the provided project were already PHPUnit classes. No Pest bootstrap is needed.

2. Back up your current working project. Extract this ZIP to a **new directory** first; don't overwrite `.env`, your real database or existing user files. Merge the source after checking it.

3. In the extracted project directory:
   ```powershell
   composer install
   npm install
   npm run build
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   If `composer install` warns the lock file's content hash is stale after removing Pest from the failed initial setup, run `composer update --lock` to synchronize metadata while preserving locked versions. If Composer cannot resolve PHP extensions, verify CLI PHP configuration via `php --ini`.

4. For SQLite, set `DB_CONNECTION=sqlite` in `.env`, then create the database file if missing:
   ```powershell
   New-Item database\database.sqlite -ItemType File -Force
   php artisan migrate
   php artisan db:seed
   ```
   **Never run `migrate:fresh` against a database containing real records.**

5. Create your first admin **interactively, with no bundled credentials**:
   ```powershell
   php artisan barangay:create-admin
   ```
   At the admin dashboard open **Barangay settings** and enter the approved actual barangay name, signatory details and a reviewed privacy notice. Public applications are **closed by default** (HTTP 503) until an admin enters a real office name, replaces the generic privacy notice with a reviewed one, and checks **Enable public applications**.

6. Start the local website:
   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Home: `http://127.0.0.1:8000/`; staff login: `/login`; staff: `/dashboard`; QR posters: `/staff/qr-codes`.

7. Test PHP feature tests:
   ```powershell
   php artisan test
   ```
   On a fresh installation with Composer and the SQLite PHP extension present, all tests should be runnable. They **have not been executed in the ZIP-producing sandbox** because Composer and required PHP extensions are unavailable there; syntax linting was performed instead.

## QR codes / production hostname

Staff page **QR code posters** uses the local `qrcode-generator` npm library bundled into Vite assets. Run `npm install` (not `npm ci`) after extraction to install this added dependency and regenerate `package-lock.json` before building. QR codes encode only PUBLIC form URLs, never applicant data.

**Do not print QR codes from `127.0.0.1` or `localhost`**: phones cannot reach your computer through those addresses. Deploy to an HTTPS domain, verify `APP_URL` and the configured trusted host, then open the QR page via the final domain and print. Reprint if your domain changes.

## Printing and legal restrictions

- The bundled templates are **draft wording**, not official barangay forms. Admin can replace headings, body, footer (escaped plain text placeholders `{{name}}`, `{{address}}`, `{{purpose}}`, `{{date}}`, `{{reference}}`).
- Authorized staff approves an application before the **Record printing & open document** action. Print via browser Print (Ctrl+P), choose a printer or Save as PDF. The application does not produce server-side PDF documents.
- No simulated signature or fake seal is generated. The actual barangay must supply the approved template, physical or legally supported signature, seal, serial numbering if required, and release procedure.
- Cedula type is **intake/worksheet only**, expressly marked **NOT A COMMUNITY TAX CERTIFICATE**. Official community tax certificates and collections require authorized treasury procedures, prescribed forms, and appropriate delegation. Business-related clearances may require city/municipality processing and are excluded.

## Security and deployment checklist

- Disable `APP_DEBUG` in production, configure HTTPS, secure sessions, actual mail server if password reset is enabled, and test backups and restores.
- Do not expose `.env`, DB files, local logs, or QR tracking credentials. Never share the private tracking code; tracking uses a random 48-character code whose SHA-256 hash is stored in the database.
- `personal_data` is encrypted with Laravel's `encrypted:array` cast; **preserve `APP_KEY` safely**, as losing it makes stored records unreadable. Do not rotate it casually after storing real data.
- Only verified, active staff accounts with `role=staff` or `role=admin` can access internal pages. Public registration is disabled. Admin accounts can add and disable staff users. Use 2FA for privileged users.
- Collect only necessary data, provide barangay-approved notice and retention policy, plan a privacy impact assessment, access logging reviews, encryption backups, breach response, and data deletion process under the Data Privacy Act.
- This remains an MVP undergoing operational verification: schedule pen testing, file/log permissions review, rate-limit tuning, an audit of database retention, approved legal templates, and supervised staff acceptance testing before public deployment.

## PHP version, backups and nightly automation

This project is pinned to **PHP 8.4** in `composer.json` (platform `8.4.0`) and `.php-version`. `composer install` and the test suite refuse to run on the older XAMPP PHP 8.2; select the Herd 8.4 binary as shown in the installation steps before `composer install`, `php artisan test` or any backup command.

Encrypted nightly database backups run at 01:00 through the Laravel scheduler. Set `BACKUP_PASSPHRASE` (at least 16 characters) in `.env`, make sure the operating system runs `php artisan schedule:run` every minute, and follow `BACKUP_AND_RESTORE.md` for the restore drill, `APP_KEY`/passphrase custody and the off-site copy requirement. A backup that cannot be decrypted is not a backup.

## Data privacy (RA 10173)

Admin → **Data privacy** holds the compliance pack: versioned privacy notices (publishing a version never rewrites an old one), the consent ledger (each record stores the notice version, its SHA-256 hash, channel and timestamp), the retention schedule, the DPO register and the data-subject request log. The public `/privacy` page shows the active notice, the DPO contact, the retention table and data-subject rights; the application form shows the active notice text before its consent checkbox.

Consent is recorded automatically for online applications, walk-in encoding and registry registration. Data-subject access/erasure is performed from a resident profile: export downloads a JSON copy and logs a `DSR-…` reference; erasure deletes the registry row, anonymizes every linked request and issuance copy and de-identifies consent records, and is refused while an application is in process or the resident is a party to a blotter case. Every action writes to the activity log.

Retention is configured in `config/privacy.php` (overridable with `PRIVACY_*` environment variables). `php artisan barangay:privacy:purge` is a dry run; `--force` enforces it, and the scheduler runs the enforcing pass on the 1st of each month at 02:30 unless `PRIVACY_AUTOMATED_PURGE=false`. Blotter/KP records and business permits are never purged automatically.

## Treasury: fees, official receipts and collections

**Treasury & collections** (visible to the administrator, treasurer and secretary; fee and payment actions only for the administrator and treasurer) holds the per-service fee schedule, the official receipt series and the daily collection summary. Fees are dated rows: the latest row whose effective date has passed is the amount charged, and older amounts remain in the history. The amount is frozen on the request when it is approved (or at the first collection if no fee was set at approval) and stored in `document_requests.assessed_fee`; editing the fee schedule afterwards never changes the balance of a request already in process. Assessed fee, paid + waived total and balance appear on each request page.

Record a payment from the request page. Cash collections draw the next number from the active OR series (`A-000001`, `A-000002`, …) in a locked transaction; the series is never renumbered and voided receipts keep their number. Voiding a receipt (reason required) also voids its payment, puts the balance back on the request and removes the amount from the day's collected total while keeping the receipt listed. Payments require an approved request, a configured fee and an active series unless the whole balance is waived.

Waivers come from the linked registry resident's sector flags only: senior citizen 20% (RA 9994), PWD 20% (RA 10754), indigent 100%, with percentages in `config/treasury.php` to match the barangay ordinance. A waiver requires a reason and cannot exceed the outstanding balance; one waiver is allowed per request, and a fully waived request records no official receipt. Voiding a payment reverses its receipt when it has one, and reverses a waiver-only payment too, reopening the balance. `admin`/`treasurer` can review the day's collected, waived and voided totals by method at **Treasury → Daily collection summary**. Every collection has a printable official receipt (OR number, payor, service, amount, method, date and collecting officer) linked from the receipt number in the payment history and the daily summary; a voided receipt prints with a VOID stamp and its reason instead of being reissued under the same number.

## Control numbers and document verification

Preparing a document assigns a permanent control number (`BRG-<year>-<sequence>`), a per-copy secret and a 12-character verification code, and the printed sheet carries a QR code linking to the public verification page. `GET /verify` accepts a control number plus code; it reports **valid**, **voided** or **unknown**, and refuses to confirm a number without the signed code. The signature is an HMAC over the control number and the per-copy secret using a key derived from `APP_KEY`, so rotating `APP_KEY` invalidates old verification codes (the page then reports the document as unverifiable, never as valid).

On a request page, **Void & reissue** marks the current copy void with a reason and prepares a replacement with a new control number, linking old to new (`superseded_by_id` / `reissued_from_id`). The old number stays in the issuance history, verifies as voided and points to its replacement; nothing is renumbered. QR codes are generated locally by `bacon/bacon-qr-code` (no external QR service), so certificate data never leaves the server.

## Important developer notes

- Do not run `php artisan migrate:fresh --seed` on a live database: it deletes all requests.
- `document_requests.personal_data` is encrypted as one JSON payload. It is not searchable by applicant name; staff can filter by reference, status, or document type. Future resident record matching requires explicit data-minimization design.
- Status transitions are checked inside DB transactions with row locking to reduce conflicting staff actions.
- PDF is browser print/save-to-PDF, not backend `dompdf`. There is no e-signature or QR verification of issued certificates.
- The prototype has no resident portal login; residents should store their tracking code securely. Requests marked Needs correction can be securely revised using the original private tracking credentials, reviewed and resubmitted. In-person verification remains a staff responsibility.

## Barangay Clearance demo update

The resident application has a **three-stage workflow**: Fill out → Review → Final submit.
The following fields are supported: first/middle/last name, suffix, date of birth (age shown automatically), residential address, **civil status** (the requested "Status" field), nationality, and purpose. Contact number is optional. Age is calculated from the birth date as of the date shown; it is not persisted as a fixed integer.

The review draft is encrypted in the Laravel session and expires after **30 minutes**; the barangay document request record is created only on final submission. The existing `document_requests.personal_data` encrypted JSON column stores these added fields, so **no new migration is necessary**. Staff can view all fields in their protected request details page.

The approved template editor supports placeholders: `{{name}}`, `{{age}}`, `{{date_of_birth}}`, `{{civil_status}}`, `{{nationality}}`, `{{suffix}}`, `{{address}}`, `{{purpose}}`, `{{date}}`, and `{{reference}}`, plus `{{residency_since}}` and `{{residency_months}}` for applications linked to a registry resident (used by tenure certificates). **Existing customized templates are not overwritten by seeding.** The new default clearance template uses age, civil status, and nationality. If a clearance template already exists, update it manually via Admin → Templates.

**For a local classroom QR demo:**

1. Open the project in VS Code PowerShell and select Herd PHP 8.4: `$env:PATH = "C:\Users\ACER\.config\herd-lite\bin;$env:PATH"`.
2. Run `php artisan db:seed` after the original migration. Run `php artisan barangay:create-admin` once if you have not already created an admin.
3. Log in at `/login`, open Admin → Barangay settings, configure a fictional sample barangay and a properly reviewed privacy notice for testing, and enable public requests; **use dummy identity details only** for the demo.
4. Start Laravel for LAN access: `php artisan serve --host=0.0.0.0 --port=8000`. Obtain the computer's local IPv4 address using `ipconfig`. Make sure phone and computer are on the same private Wi-Fi and the firewall allows the app only on that trusted network.
5. In the desktop browser, open `http://YOUR-LAN-IP:8000/login` and the staff **QR code posters** page. The QR contains `http://YOUR-LAN-IP:8000/request/barangay-clearance`. Scan with phone and submit dummy data.
6. The resident gets a private tracking link; staff see the new request under Dashboard → Document requests, open the details, change Pending → Under review → Approved → Prepare printing, then Print / Save as PDF.
7. A phone cannot scan a localhost/127.0.0.1 QR successfully; for real deployment, use a secure HTTPS website and an approved privacy process.

Do not send sensitive identity information through screenshots or actual demo entries.

## v1.5 additions

See `AUDIT_DATABASE_BACKEND_FRONTEND_V15.md` and `INSTALL_AND_TEST_V15.md` for source findings, corrections to the request workflow, protected preparation snapshots, account safeguards, additive migrations and the complete acceptance checklist.
