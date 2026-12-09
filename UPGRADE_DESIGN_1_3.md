# Barangay Document System — UI Consistency Patch v1.3

This is a layout-only upgrade for a project already running v1.2. It does **not** modify databases, migrations, the QR destination, document submission logic, role checks, or existing accounts.

## Fixes
- Staff document screens, request reports, admin pages, and account settings now use **one shared navigation and topbar**. The files are `resources/views/layouts/partials/navigation.blade.php` and `topbar.blade.php`.
- Profile, Security, and Appearance use the same background, containers, and navigation as other staff pages. Their compact tabs remain inside the page and are no longer a second competing sidebar.
- Login, Forgot Password, Reset Password, Two-Factor Challenge, Confirm Password, and Verify Email use the same branded responsive auth layout.
- Light/Dark/Auto preferences still use the browser's existing appearance setting. The blue-to-teal gradient is applied to auth branding, selected account tabs, and action surfaces.
- Account page titles use Barangay Document Services branding instead of generic Laravel.

## Install safely
1. Back up the entire working project. Keep copies of `.env` and `database/database.sqlite` outside it.
2. Stop local development server only if you need to replace files safely.
3. Extract the **patch ZIP** into `C:\xampp\htdocs\Projects\`, merging the `barangay-document-system` folder and replacing matching files. Do **not** place a nested `barangay-document-system` folder inside your existing project.
4. From `C:\xampp\htdocs\Projects\barangay-document-system`, clear cached views using PHP 8.4:

```powershell
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan optimize:clear
```

5. Refresh the browser using **Ctrl + Shift + R**. If needed, restart `artisan serve`.
6. Test `/login`, `/forgot-password`, `/settings/profile`, `/settings/security`, `/settings/appearance`, `/dashboard`, and `/staff/qr-codes`.
7. Run the Laravel regression suite:

```powershell
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan test
```

No npm rebuild or migration is required; styling is served from `public/css/barangay-unified.css`.

## Notes
- Don't expose a local application with `APP_DEBUG=true` through a public tunnel.
- Password reset emails require properly configured mail transport; the layout patch does not configure email delivery.
- This source release received static checks; full Laravel feature tests and phone/browser flows must be run on your Windows installation.
