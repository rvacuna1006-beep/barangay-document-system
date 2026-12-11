# Deployment to Render

## 1. GitHub repository

The source is hosted at `https://github.com/rvacuna1006-beep/barangay-document-system` (private).

## 2. Create the Render Blueprint

1. Open the Render Dashboard.
2. Choose **New -> Blueprint**.
3. Connect the GitHub repository `rvacuna1006-beep/barangay-document-system`.
4. Render reads `render.yaml` and creates:
   - Web service `barangay-document-system` (Docker, starter plan, 1 GB persistent disk)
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

## 4. Persistent storage

The container's own disk is wiped on every deploy. `render.yaml` attaches a 1 GB Render disk named `barangay-storage` at `/var/www/html/storage/app`. This keeps uploaded files and `storage/app/backups` across deploys. The startup script recreates the folders, takes ownership, and runs `php artisan storage:link` so public files are served.

A disk needs a paid instance type, so the web service is on the `starter` plan. Render disks also block zero-downtime deploys.

### Alternative: S3-compatible storage

If you prefer object storage (works on the free plan), install the adapter and point the app at it:

```bash
composer require league/flysystem-aws-s3-v3:^3.0
```

Then set these in Render and use the `s3` disk:

| Variable | Notes |
|---|---|
| `FILESYSTEM_DISK` | Set to `s3` |
| `AWS_ACCESS_KEY_ID` | Bucket key |
| `AWS_SECRET_ACCESS_KEY` | Bucket secret |
| `AWS_DEFAULT_REGION` | e.g. `us-east-1` |
| `AWS_BUCKET` | Bucket name |
| `AWS_ENDPOINT` | Set for non-AWS providers (R2, Spaces, B2) |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` for most non-AWS providers |

The `s3` disk already exists in `config/filesystems.php`. Note: the encrypted backup command writes to a local path, so moving backups to S3 needs a small change to that command.

## 5. Post-deploy

- The web service runs `php artisan migrate --force` on startup (gated by `RUN_MIGRATIONS=true`). It retries while the database starts, then fails the deploy if migrations keep failing. The worker does not run migrations.
- The web service runs the Laravel scheduler in the background (`RUN_SCHEDULER=true`). It fires `barangay:backup` nightly and `barangay:privacy:purge` monthly. These run inside the web container so they can write to the persistent disk. A Render cron job cannot attach a disk, so a separate cron service would not reach the backup folder. If you move backups to S3, a Render cron job becomes an option. Scheduler output goes to stderr, so task failures show in the Render logs. The scheduler restarts itself if it exits.
- Do **not** run `php artisan db:seed` in production. It adds demo residents and sample data. Create the first admin with the command in section 6.
- The queue worker processes resident notifications. On the free plan, replace the worker with a cron job or set `QUEUE_CONNECTION=sync`.

## 6. Create the first admin (production)

The `barangay:create-admin` command creates one active, email-verified administrator. It has no default credentials and changes nothing else. Use it once instead of seeding demo data.

1. Open the web service in the Render Dashboard.
2. Choose **Shell**.
3. Optional: check that an admin does not exist yet.
   ```bash
   php artisan tinker --execute="echo \App\Models\User::where('role','admin')->count();"
   ```
   If the count is above `0`, skip the rest of this section.
4. Run the command once, in the interactive shell:
   ```bash
   php artisan barangay:create-admin
   ```
5. Enter the administrator name, email, password (at least 12 characters), and confirm the password.
6. Store the password in a password manager. Do not share it in chat and do not commit it.

The command fails if the email already exists or the password is too short, so it is safe to retry. It needs an interactive shell, because it prompts for each value. To add more staff later, use the Staff screen in the Admin area.

## 7. Local git push (if needed)

```bash
git remote add origin https://github.com/rvacuna1006-beep/barangay-document-system.git
git push --force -u origin main
```

The remote already contains scaffolding commits, so a force push is required the first time.
