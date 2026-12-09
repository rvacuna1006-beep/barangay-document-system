# Barangay Document System v1.2 — Responsive navigation & gradient appearance

## Changes

- Staff sidebar: collapsible 75px desktop rail, scrollable navigation sections, slide-out mobile drawer with backdrop and Escape-to-close.
- Improved headers: compact tablet/phone controls and direct appearance selection.
- Appearance choices: Light, Dark, and Auto (follows OS). Preferences survive page refreshes and are kept **per browser** using localStorage, not in the database.
- Gradient visual theme: blue-to-teal accents, gradients on navigation, buttons, branding, and hero section; updated contrast for dark forms, dashboards, tables, and status messages.
- Barangay Settings: additional display appearance card separate from government-configuration save form. Changing appearance needs no Save settings action.
- Account Settings → Appearance: synchronized with the toolbar and public forms on the same browser.
- The QR form and document-handling backend are unchanged. Printable documents retain a plain white document format.

## Install from the full source ZIP

1. Back up your existing Laravel project, especially `.env`, `database/database.sqlite`, uploads, and all local custom edits.
2. Extract the provided source ZIP into `C:\xampp\htdocs\Projects`, preserving the `barangay-document-system/` folder layout. Merge changed source files. **Do not delete your existing project before extracting.**
3. Confirm `.env`, your SQLite database, and your installed `vendor/` and `node_modules/` are still present.
4. Open a PowerShell terminal from the project directory and run:

   ```powershell
   & "C:\Users\ACER\.config\herd-lite\bin\php.exe" artisan optimize:clear
   & "C:\Users\ACER\.config\herd-lite\bin\php.exe" artisan test
   ```

5. Reload with `Ctrl+Shift+R` on desktop or clear the site's cached data on mobile if an old stylesheet is visible. All UI assets for this release live in `/public/css` and `/public/js`; no npm build is necessary solely for these changes.

## Install from the small PATCH ZIP instead

Back up the project and extract the patch ZIP into `C:\xampp\htdocs\Projects`, preserving the nested `barangay-document-system` structure and replacing files. It has only changed source files; no database, lockfile, `.env`, uploads, or PHP dependencies.

## Verify

- Desktop: use the top-left collapse button. Reload to confirm the rail remains collapsed.
- Phone/tablet: tap the menu icon to open the drawer; tap the backdrop or press Escape to close.
- Change Light/Dark/Auto in the top right. Reload to verify the preference remains selected.
- Open Administrator → Barangay Settings or Account Settings → Appearance; toggles stay synchronized in the **same browser**.
- Open a resident QR form and check that fields and review page have proper styles in both modes.
- Open an approved document's print page and confirm the certificate remains white and printable.

## Notes

- Appearance choices are browser-local, not shared across users or devices. Everyone sees the same **default gradient palette**; only light/dark appearance can differ on each browser.
- For a real deployment, verify contrast, accessibility, privacy notices, printing templates, staff access controls, and HTTPS behind your permanent hostname.
- The PHP feature test `tests/Feature/AppearanceNavigationTest.php` was added to guard appearance and navigation markup.
- This release does not change migrations, authentication, request records, or Cloudflare setup.
