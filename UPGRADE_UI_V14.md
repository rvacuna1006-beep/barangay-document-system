# Upgrade from Barangay System v1.3 to v1.4 (UI/UX Audit Release)

This patch is **presentation-only**. It keeps your existing data, credentials, routes, controllers, migration history, Laravel 13 and Vite setup.

1. Back up `C:\\xampp\\htdocs\\Projects\\barangay-document-system` including `.env` and `database\\database.sqlite`.
2. Extract the **patch ZIP** so that its `barangay-document-system` folder merges with `C:\\xampp\\htdocs\\Projects\\barangay-document-system`. Verify the new file is `public\\css\\barangay-v1-4.css` and that the Blade files in `resources\\views` were replaced. **Do not extract the patch as an extra nested directory**.
3. In VS Code PowerShell, run:

```powershell
cd C:\xampp\htdocs\Projects\barangay-document-system
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan optimize:clear
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan test
```

4. Restart the Laravel dev server if you changed layout files. Refresh with Ctrl+Shift+R. Since CSS and JS are in `public/`, `npm install` / `npm run build` are **not needed** for this patch.
5. Check Login, Forgot Password, Profile, Security, Appearance, Dashboard, Document Requests, QR posters, Resident Form, Review, Tracking and Printing on phone and desktop.

**No database migrations required.** If tests fail, save the output and report the failing assertion; do not run `migrate:fresh`. Use only fictional personal data when exposing a development machine through Cloudflare Quick Tunnel. Set `APP_DEBUG=false` before any internet access.
