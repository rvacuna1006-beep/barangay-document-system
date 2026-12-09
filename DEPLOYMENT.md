# Deployment to Render

## 1. GitHub repository

The source is hosted at `https://github.com/rvacuna1006-beep/barangay-document-system` (private).

## 2. Create the Render Blueprint

1. Open the Render Dashboard.
2. Choose **New -> Blueprint**.
3. Connect the GitHub repository `rvacuna1006-beep/barangay-document-system`.
4. Render reads `render.yaml` and creates:
   - Web service `barangay-document-system` (Docker, free plan)
   - Worker `barangay-queue-worker` (Docker, starter/paid plan)
   - PostgreSQL database `barangay-db` (free plan)

## 3. Required environment variables

Set these in the Render Dashboard (values marked `sync: false` in `render.yaml`):

| Variable | Required | Notes |
|---|---|---|
| `APP_KEY` | Yes | Generate locally: `php artisan key:generate --show` |
| `APP_URL` | Yes | Public URL of the web service, e.g. `https://barangay-document-system.onrender.com` |
| `BACKUP_PASSPHRASE` | Optional | At least 16 characters. Needed for encrypted backups. |
| `BREVO_API_KEY` | Optional | Enables resident SMS/email notifications. Leave empty to disable. |
| `BREVO_SMS_SENDER` | Optional | SMS sender name (max 11 chars). |
| `BREVO_FROM_ADDRESS` | Optional | Verified sender email address. |
| `BREVO_FROM_NAME` | Optional | Sender display name. |

All other variables are set automatically by `render.yaml` or the database.

## 4. Post-deploy

- The web service runs `php artisan migrate --force` on startup (gated by `RUN_MIGRATIONS=true`). It retries while the database starts, then fails the deploy if migrations keep failing. The worker does not run migrations.
- Run `php artisan db:seed` once if you need demo data (via Render Shell).
- The queue worker processes resident notifications. On the free plan, replace the worker with a cron job or set `QUEUE_CONNECTION=sync`.

## 5. Local git push (if needed)

```bash
git remote add origin https://github.com/rvacuna1006-beep/barangay-document-system.git
git push --force -u origin main
```

The remote already contains scaffolding commits, so a force push is required the first time.
