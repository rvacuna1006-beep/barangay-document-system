# Version 1.5 — Upgrade and Verification

## Safeguard the working installation

**The source ZIP does not include your `.env`, real database, vendor, node_modules, or lockfiles.** Never replace those from another environment. For the easiest upgrade, use `barangay_document_system_v1_5_patch.zip` instead of the complete source.

1. Stop the Laravel server for the short maintenance window; stop Cloudflare Tunnel so the public form is not used during schema changes.
2. Back up the full `C:\xampp\htdocs\Projects\barangay-document-system` folder or at minimum `database\database.sqlite`, `.env`, and the existing Composer/npm lockfiles. Keep backups outside the public web directory and limit access. For an active SQLite database, stop writes first to avoid an inconsistent copy.
3. Extract the patch ZIP into `C:\xampp\htdocs\Projects\` (merge the `barangay-document-system` directory, replacing source files only). The patch does not contain your SQLite database, real `.env`, or `vendor`.

## Commands (PowerShell)

```powershell
cd C:\xampp\htdocs\Projects\barangay-document-system
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" -v
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan migrate
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan optimize:clear
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan test
npm audit
```

No Composer/npm dependency was added by v1.5. There is **no need to run `migrate:fresh`, `db:wipe` or `key:generate`**. Doing so could destroy access to existing encrypted requests. No frontend recompilation is required for the v1.5 patch: new CSS is served from `public/css`.

## Functional acceptance test (use fictional information)

1. Login as Admin; verify Profile, Security, Appearance, Dashboard and template/settings pages still load.
2. Open public Barangay Clearance form on a phone; enter dummy info; review; submit; save reference + private token.
3. Staff opens the request: Pending -> Under review. Attempt approval **without** checking verified requirements; expect validation error. Check it; approve.
4. For a separate request: Pending -> Needs correction with a clear reason. Open private tracking link and click **Correct my application**. Change last name/address; review, submit, then verify the **same reference** is Pending with revision 1 and timeline recorded.
5. Prepare and open an approved printable certificate. Edit the document template and barangay signatory afterwards. Reopen the prepared certificate; confirm it **still shows the original frozen version**. Only newly prepared documents use new wording.
6. Open Request list and test status/date/reference filters; export CSV and confirm it has operational data only, no applicant names/addresses.
7. On Staff Accounts, verify pagination and that the last active admin cannot be disabled. Profile no longer offers self-deletion.
8. Test responsive layout on desktop and at least two phone widths, including dark mode and keyboard tab navigation.
9. Verify QR URL from saved HTTPS address, scan while both Laravel and Cloudflare are running; old Cloudflare Quick Tunnel QR codes expire with old tunnel links.
10. Check `storage/logs/laravel.log` for new runtime exceptions. Do not share unredacted records, credentials or private tracking tokens.

## If a migration fails

Stop and capture the **complete terminal error**. Do not use destructive migration commands. Restore the pre-upgrade folder and database together if necessary, respecting encryption key consistency. Contact the developer to reconcile a partially applied migration before retrying.

## Deployment boundary

This remains a prototype for demonstration until actual templates, privacy notice, authorized roles and processes, HTTPS hosting and backups are approved and tested. Use dummy resident information on Quick Tunnels. Keep `APP_DEBUG=false` before any public network access.
