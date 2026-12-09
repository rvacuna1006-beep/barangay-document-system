# Barangay Document Request & Printing System

Laravel 13 + Livewire starter kit; secure, QR-based resident document requests, review-before-submit, and staff approval / printing workflows.

**Read [INSTALL_UPGRADE.md](INSTALL_UPGRADE.md) first** when upgrading an already-running Windows/XAMPP/Laravel Herd installation. Never delete or overwrite your `.env`, SQLite database or existing administrator account.

- [Release audit / improvements](RELEASE_AUDIT.md)
- [Remote demo checklist](DEMO_CHECKLIST.md)
- [Original MVP documentation](README_BARANGAY.md)

## Public flow

QR → `/request/barangay-clearance` → First/Middle/Last/Suffix, DOB/auto-age, address, civil status, nationality and purpose → Review → Final submit → private tracking code. Residents do not register.

## Staff flow

Dashboard → Review requests → Verify → Approve → Prepare for printing → Mark released. Approved templates must be supplied by the actual barangay. Cedula remains information intake only.

## Added in consolidated v1.1

- Automated Cloudflare public URL recording with `scripts/start-remote-demo.ps1` and `barangay:set-public-url`.
- QR URL stored in database and reused on refresh and across staff browsers.
- Mobile form and dashboard accessibility improvements.
- Request metrics, 7-day intake trend, 7/30/90-day operational reports, metadata-only CSV exports.
- Admin-only Activity Log and additional access/security tests.
- Removed broken Sign-up link from login after disabling public registration.

> This code release has been statically checked but requires local `php artisan test`, `npm run build`, and real mobile/browser testing. It is **not approved for production collection of residents' personal information** without barangay signoff and a privacy/security assessment.
