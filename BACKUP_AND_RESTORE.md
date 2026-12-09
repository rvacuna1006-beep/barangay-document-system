# Encrypted Nightly Backups — Setup, Verification and Restore Runbook

The application backs up its database every night at **01:00** and encrypts the
archive with AES-256-GCM. A backup that cannot be decrypted is worthless, so this
document covers the two secrets you must keep safe and the restore drill you must
practise.

## What is included and what is not

| Included | Not included (store separately) |
| --- | --- |
| Every table: residents, households, document requests, issuances, business permits, blotter cases, hearings, settlements, audit logs, users, sessions, jobs | `.env` (mail, DB and app secrets) |
| Encrypted applicant data exactly as stored | `APP_KEY` — **without it, restored encrypted records are unreadable** |
| | `BACKUP_PASSPHRASE` — **without it, the archive cannot be opened** |
| | Uploaded files under `storage/app` (none are used yet) |

Keep `APP_KEY` and `BACKUP_PASSPHRASE` in a password manager plus a sealed
envelope in the barangay safe. They are two different secrets and both are
required for a real restore.

## One-time setup

1. **Set the passphrase** in `.env` (at least 16 characters, generated randomly):

   ```bash
   php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
   ```

   ```dotenv
   BACKUP_PASSPHRASE=<paste the generated value>
   # BACKUP_KEEP=30        # nightly archives kept locally
   # BACKUP_PATH=          # defaults to storage/app/backups
   ```

2. **Create the directory** (it is git-ignored):

   ```bash
   mkdir -p storage/app/backups
   chmod 750 storage/app/backups   # Linux/macOS
   ```

3. **Run one backup manually and confirm the file exists:**

   ```bash
   php artisan barangay:backup
   ```

   Expected output: `Encrypted sqlite backup written to .../barangay-sqlite-YYYY-MM-DD-HHMMSS.brgbkp (NNN.N KB).`

4. **Set the timezone** so "01:00" means 1 AM in the barangay, not UTC:

   ```dotenv
   APP_TIMEZONE=Asia/Manila
   ```

   Then run `php artisan config:clear`. `php artisan schedule:list` shows the
   next due time in local time.

5. **Schedule it.** The Laravel scheduler entry runs at 01:00; the operating
   system must call `schedule:run`.

   Linux/macOS (crontab, replaces other Laravel entries if present):

   ```cron
   * * * * * cd /var/www/barangay && php artisan schedule:run >> /dev/null 2>&1
   ```

   Windows (Task Scheduler; run once in an elevated Command Prompt, adjust paths):

   ```bat
   schtasks /Create /SC MINUTE /MO 1 /TN "Barangay Scheduler" ^
     /TR "\"C:\php\php.exe\" \"C:\Projects\barangay-document-system\artisan\" schedule:run" ^
     /RU SYSTEM
   ```

   Verify with `schtasks /Query /TN "Barangay Scheduler"` and by checking that a
   new `.brgbkp` file appears the morning after.

   > Run **either** the Laravel scheduler (recommended) **or** a direct 01:00 task
   > that calls `php artisan barangay:backup`. Running both only creates duplicates.

6. **Copy archives off-site.** A backup on the same disk as the database does not
   survive a disk failure or ransomware. Pick one and document it:

   ```bash
   # Any S3-compatible bucket (AWS CLI configured with a restricted key)
   aws s3 sync storage/app/backups s3://barangay-backups/ --sse AES256

   # Or a second machine / NAS over SSH
   rsync -az storage/app/backups/ backup-host:/srv/barangay-backups/
   ```

   Keep at least 90 days off-site even though only 30 are kept locally. Off-site
   storage must also be encrypted at rest and access-restricted.

## Daily checks

- `storage/logs/laravel.log` contains `Database backup created` with file, driver,
  byte count and how many old archives were pruned.
- A failure logs `Database backup failed during dump` / `during encryption` and the
  command exits non-zero, so a monitoring check on either signal catches it.
- Once a month, open the newest archive with the restore drill below.

## Restore runbook

You need: the archive, `BACKUP_PASSPHRASE`, the matching `APP_KEY`, and the `.env`
for that deployment.

1. **Stop writes.** Put the site into maintenance mode and stop the queue worker:

   ```bash
   php artisan down
   ```

2. **Decrypt the archive** (this never touches the live database):

   ```bash
   php artisan barangay:backup:decrypt storage/app/backups/barangay-sqlite-2026-12-04-010000.brgbkp
   ```

   It writes `barangay-sqlite-2026-12-04-010000.sqlite` (SQLite) or `.sql`
   (MySQL/PostgreSQL). Add `--output=/tmp/restore.sqlite` to choose the location,
   `--force` to overwrite.

3. **Restore per driver.**

   SQLite (the file *is* the database):

   ```bash
   mv database/database.sqlite database/database.sqlite.before-restore
   cp barangay-sqlite-2026-12-04-010000.sqlite database/database.sqlite
   ```

   MySQL / MariaDB:

   ```bash
   mysql -u barangay -p barangay_system < barangay-mysql-2026-12-04-010000.sql
   ```

   PostgreSQL:

   ```bash
   psql -U barangay -d barangay_system -f barangay-pgsql-2026-12-04-010000.sql
   ```

4. **Restore secrets.** Put the original `APP_KEY` (and DB credentials) back into
   `.env`. If `APP_KEY` differs from the one used at backup time, encrypted columns
   such as `personal_data`, `complaint_details` and `settlement terms` will fail to
   decrypt. Run `php artisan config:clear`.

5. **Verify before going live.**

   ```bash
   php artisan migrate:status      # every migration should be "Ran"
   php artisan barangay:backup     # proves writes and dumps still work
   ```

   Then sign in and check, in order: the dashboard counts, one resident profile,
   one document request and its print view, one blotter case, and the activity log.
   Only then:

   ```bash
   php artisan up
   ```

6. **Record it.** Note the archive name, who restored it, when, and what was
   verified in the barangay's logbook.

## Quarterly restore drill

Do this on a laptop or staging copy, never on the live server:

1. Install the app at the pinned PHP version (`composer install`, `npm run build`).
2. Decrypt the newest archive and restore it as above.
3. Confirm you can log in, see the expected number of residents and requests, open
   an encrypted request, and print a document.
4. Delete the drill copy afterwards.

If the drill fails because of a missing `APP_KEY` or passphrase, fix the custody
process before the next real incident.

## Retention and off-site notes

- Local retention is `BACKUP_KEEP` (default 30 nightly archives ≈ one month).
- Off-site retention of at least 90 days is recommended for recovery from slow
  corruption or a security incident discovered late.
- Never commit archives: `storage/app/backups` ignores its contents by design.
- Do not email archives; if you must transfer one, use an encrypted channel and
  change the passphrase afterwards.
