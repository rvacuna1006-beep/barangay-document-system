# Barangay Clearance QR → Form → Review → Final Submit → Staff Print (Patch)

This ZIP contains **only changed application files**; it deliberately does not include `.env`, `database.sqlite`, `vendor`, `node_modules`, `package.json`, `vite.config.js` or any admin credentials. It is meant for the Laravel project you already migrated and whose Vite build is working.

## Installation (VS Code PowerShell)

1. **Back up your project** before replacing any files. Stop `php artisan serve` with Ctrl+C if it is running.
2. Extract **the contents** of this patch ZIP into `C:\xampp\htdocs\Projects\barangay-document-system` and select **replace** when Windows asks. The archive contains paths such as `app/Http/Controllers/PublicDocumentController.php` and `resources/views/public/review.blade.php`, so these must be merged into the existing project root rather than into a nested subfolder.
3. Start a new VS Code PowerShell terminal inside the project and run:

   ```powershell
   $env:PATH = "C:\Users\ACER\.config\herd-lite\bin;$env:PATH"
   php -v
   php artisan optimize:clear
   php artisan db:seed
   php artisan route:list --path=request
   ```

4. If no admin exists yet, run **once**: `php artisan barangay:create-admin`. Keep the password private. No new database migration is required.
5. Log in via `/login` using your administrator. Open **Admin → Barangay settings**: configure a **fictional demo** barangay name, a signatory and a barangay-reviewed privacy notice, then enable public applications. Open **Templates & services** and ensure the **Barangay Clearance** service is enabled.
6. For a private Wi-Fi classroom phone demo, run:

   ```powershell
   ipconfig
   php artisan serve --host=0.0.0.0 --port=8000
   ```

7. Read your computer's LAN IPv4 address in `ipconfig` (e.g., `192.168.1.10`). On the **computer** open `http://YOUR-LAN-IP:8000/login` (NOT localhost) and sign in. Open **QR code posters**, click **Barangay Clearance QR only**, and scan it using a phone connected to the **same private Wi-Fi**. (On Windows, allow the server only on Private networks if asked.) If a LAN firewall blocks access, test the URL directly on the phone.
8. Resident: fill **First Name, Middle Name, Last Name, Suffix, Birth Date (auto Age), Address, Civil Status, Nationality, Purpose**. Contact number is optional. Click **Review my details →**, inspect the private review, use **Edit information** if needed, then check confirmation and click **Final submit**. A reference + private tracking link are shown.
9. Staff: Dashboard → **Document requests** → **Open**, then **Start review → Approve request → Record printing & open document → Print / Save as PDF**. This is staff-only, and approval is mandatory.
10. For the printable clearance's applicant fields to be incorporated into its text, open **Admin → Templates & services** and use supported placeholders. The new default template (if this service has not been seeded before) includes age, civil status, and nationality; an existing template is intentionally NOT overwritten. Sample placeholders: `{{name}}`, `{{age}}`, `{{civil_status}}`, `{{nationality}}`, `{{address}}`, `{{purpose}}`, `{{date_of_birth}}`, `{{date}}`, and `{{reference}}`. Confirm official format with the actual barangay.

## Routes

- `GET /request/barangay-clearance` — public applicant form
- `POST /request/barangay-clearance/review` — validate/hold review draft (not submitted yet)
- `GET /request/barangay-clearance/review` — review screen
- `POST /request/barangay-clearance` — final submission only from review
- `GET /staff/qr-codes?document=barangay-clearance` — **staff-only** QR poster
- `GET /staff/requests` — **staff-only** request queue

## Safety and test notes

- Public requests stay disabled until approved configuration is entered. For classroom tests, **use fabricated names and addresses only** and keep the server on trusted private Wi-Fi.
- Do not use localhost or 127.0.0.1 in phone-facing QR URLs; QR depends on the host from which you open the staff QR poster. For real deployment use an HTTPS domain.
- Information in review remains in an encrypted temporary session draft (30-minute expiration). No request record is created until final submission. Applicants are redirected to tracking, not into the staff interface.
- The 'Status' user field is interpreted as **civil status**, distinct from request processing status. Age is calculated, not stored as a permanent number.
- Only Laravel/PHP syntax checks and static checks could be run when preparing this patch; **full Laravel browser and database tests must be run locally** via `php artisan test`.
- This is a demonstration of a **draft printable barangay clearance**, not a government-authorized template or an automatically issued signed document.
