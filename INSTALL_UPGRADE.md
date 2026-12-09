# Barangay Document Services — Consolidated Upgrade (v1.1)

## This is a source-code upgrade, NOT an application database replacement

**Do not delete your current project. Do not run `migrate:fresh`. Do not replace your `.env`, your `database/database.sqlite`, or the two lockfiles already repaired on your computer.**

The release ZIP intentionally excludes `.env`, `database.sqlite`, `vendor/`, `node_modules/`, `storage/` runtime files, `package-lock.json`, and `composer.lock`. In particular, `package-lock.json` from the original ZIP was Vite+ based and is out of date. Your already-working `package-lock.json` is the better copy to keep.

For a completely fresh project install, restore or generate package lockfiles with a compatible PHP 8.4+ and Node/npm environment before `composer install` / `npm install`; **do not run `npm ci` before generating a matching package-lock**.

## On your Windows computer — install over your working local project

1. Stop the local Laravel development server (`Ctrl+C`) and Cloudflare Tunnel. They can be restarted after the upgrade.
2. In your existing project directory, securely back up your `.env` and SQLite database to a local folder that is not publicly shared. Prefer a complete private backup of the project as well.
3. Extract the consolidated ZIP so that its `barangay-document-system/` contents overwrite matching SOURCE FILES in `C:\xampp\htdocs\Projects\barangay-document-system\`.
4. **Keep your existing** `package-lock.json`, `composer.lock`, `.env`, `database/database.sqlite`, and dependency folders. Do not copy any of those from older downloaded fixes.
5. Open PowerShell inside the project. Run these commands (this uses Herd PHP directly):

```powershell
cd C:\xampp\htdocs\Projects\barangay-document-system
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" -v
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan migrate
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan optimize:clear
npm install
npm run build
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan test
npm audit
```

Only **one new migration** is included: `2026_10_15_000002_add_public_url_to_barangay_settings.php` which adds a nullable `qr_public_url` column. Running `artisan migrate` preserves your existing staff accounts, current requests, and templates. If the migration fails, stop and check the error before making any database changes.

6. To start the app with the same PHP version each time, open a PowerShell in the project and run:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-laravel.ps1
```

Then check `http://127.0.0.1:8000/login` and sign in using your **existing** administrator account.

## Automatic Cloudflare Quick Tunnel URL recording — no repeated pasting

Open a **second normal Windows PowerShell** where `cloudflared --version` works (if it works in Administrator PowerShell only, use that). Run:

```powershell
cd C:\xampp\htdocs\Projects\barangay-document-system
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-remote-demo.ps1
```

The script checks `http://127.0.0.1:8000/up`, starts `cloudflared tunnel`, reads the generated HTTPS `*.trycloudflare.com` URL from the tunnel output, and saves the address using `php artisan barangay:set-public-url`. This does **not** enable public requests or change your existing admin credentials.

Once the script prints `QR destination saved automatically`, refresh **Dashboard → QR code posters**. The public URL is stored in `barangay_settings.qr_public_url`, so every authorized staff account can reopen that page without retyping the address. You can also manually save an HTTPS address on that page as Administrator. The page detects its own current tunnel HTTPS address when accessed over the public domain.

If the tunnel closes or restarts, its temporary address can change, so old QR posters become invalid. Keep Laravel and cloudflared terminals open while demonstrating; use a stable named tunnel/domain when operating the real barangay office.

### PowerShell cannot find cloudflared

Restart PowerShell after installation. `cloudflared --version` must work. If necessary, use the `-CloudflaredPath` parameter with the full existing executable path; no reinstall required.

## Test after installation

- Public applications are enabled *only* when valid barangay settings, approved privacy notice, and signatory have been configured. A `503` means that the service remains closed or Laravel is in maintenance mode.
- Open the active `https://...trycloudflare.com/request/barangay-clearance` in a private browser or a phone using mobile data. Confirm CSS renders and the page is responsive.
- Complete the form using **fictional sample data**, review it, submit, and save the private status token.
- In staff dashboard, verify you see that application, start review, approve, prepare, print the official-format *draft*, and record release.
- Check QR posters display exactly the currently working HTTPS URL under the QR graphic.
- The Admin Activity Log displays QR changes, staff operations, etc.
- Request reports and CSV exports contain processing metadata, **not personal applicant fields**.

### Important boundaries

This is a document-request and printing workflow only, **not a resident registry**. Printing the draft certificate does not confer legal validity. Official templates, fee collection, authorized signatures and eligibility checks require the actual barangay's approval. Community Tax Certificate (cedula) remains intake/worksheet only; business-related clearances require the legally authorized local government process.

**This ZIP was statically reviewed and PHP/JavaScript syntax checked. Full Laravel browser and database tests could not be run in this build environment because Composer dependencies are not included.** You must run `php artisan test` locally. Resolve any failures before public use.

Before using real information over the internet: `APP_DEBUG=false`, review trusted proxies/hosts and application keys, HTTPS and session/cookie settings, secure password policies (MFA), privacy notice and consent, retention/backups/restore, and security testing. The free Quick Tunnel is appropriate for a temporary demo **with fictional data only**, not production citizen records.
