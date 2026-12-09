<?php

namespace App\Console\Commands;

use App\Support\BackupEncrypter;
use Illuminate\Console\Command;
use Throwable;

class DecryptBackupCommand extends Command
{
    protected $signature = 'barangay:backup:decrypt
        {archive : Path to a .brgbkp archive}
        {--output= : Where to write the decrypted dump}
        {--force : Overwrite an existing output file}';

    protected $description = 'Decrypt a backup archive into a restorable dump (does not touch the live database)';

    public function handle(): int
    {
        $passphrase = (string) config('backups.passphrase');
        if (mb_strlen($passphrase) < 16) {
            $this->error('Set BACKUP_PASSPHRASE to decrypt a backup.');

            return self::FAILURE;
        }

        $archive = (string) $this->argument('archive');
        if (! is_file($archive)) {
            $this->error('Archive not found: '.$archive);

            return self::FAILURE;
        }

        $contents = file_get_contents($archive);
        if ($contents === false) {
            $this->error('The archive could not be read.');

            return self::FAILURE;
        }

        try {
            $payload = BackupEncrypter::decrypt($contents, $passphrase);
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        // SQLite archives hold a database file; other drivers hold a SQL script.
        $extension = str_contains(basename($archive), '-sqlite-') ? 'sqlite' : 'sql';
        $output = (string) ($this->option('output')
            ?: preg_replace('/\.brgbkp$/', '.'.$extension, $archive));

        if (is_file($output) && ! $this->option('force')) {
            $this->error('Refusing to overwrite ['.$output.']. Re-run with --force once you have moved the existing file.');
            $this->line('The live database was not touched.');

            return self::FAILURE;
        }

        if (! is_dir(dirname($output)) && ! @mkdir(dirname($output), 0750, true) && ! is_dir(dirname($output))) {
            $this->error('Could not create the output directory.');

            return self::FAILURE;
        }

        if (file_put_contents($output, $payload) === false) {
            $this->error('The decrypted dump could not be written.');

            return self::FAILURE;
        }

        $this->info('Decrypted to '.$output.' ('.number_format(strlen($payload) / 1024, 1).' KB).');
        $this->newLine();
        $this->line($extension === 'sqlite'
            ? 'Restore: stop the app, replace database/database.sqlite with this file, restart, then sign in and check records.'
            : 'Restore: stop the app, then load this script with mysql/psql into a fresh database before pointing .env at it.');
        $this->line('Follow the full runbook in BACKUP_AND_RESTORE.md. The live database was not modified.');

        return self::SUCCESS;
    }
}
