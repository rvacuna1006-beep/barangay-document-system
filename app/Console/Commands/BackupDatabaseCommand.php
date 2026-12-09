<?php

namespace App\Console\Commands;

use App\Support\BackupEncrypter;
use App\Support\DatabaseDumper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'barangay:backup
        {--keep= : Number of archives to retain}
        {--path= : Directory to write the archive into}';

    protected $description = 'Create an encrypted database backup (scheduled nightly)';

    public function handle(DatabaseDumper $dumper): int
    {
        $passphrase = (string) config('backups.passphrase');
        if (mb_strlen($passphrase) < 16) {
            $this->error('Set BACKUP_PASSPHRASE to at least 16 characters before running backups.');
            $this->line('See BACKUP_AND_RESTORE.md for the setup and key custody steps.');

            return self::FAILURE;
        }

        $directory = (string) ($this->option('path') ?: config('backups.path'));
        if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) {
            $this->error('Could not create the backup directory ['.$directory.'].');

            return self::FAILURE;
        }

        try {
            $driver = $dumper->driver();
            $payload = $dumper->dump();
        } catch (Throwable $error) {
            $this->error('Backup failed: '.$error->getMessage());
            Log::error('Database backup failed during dump', ['exception' => $error]);

            return self::FAILURE;
        }

        $archive = rtrim($directory, '/\\').DIRECTORY_SEPARATOR
            .'barangay-'.$driver.'-'.now()->format('Y-m-d-His').'.brgbkp';
        $temporary = $archive.'.tmp';

        try {
            if (file_put_contents($temporary, BackupEncrypter::encrypt($payload, $passphrase), LOCK_EX) === false) {
                throw new \RuntimeException('The archive could not be written.');
            }
            if (! rename($temporary, $archive)) {
                throw new \RuntimeException('The archive could not be moved into place.');
            }
        } catch (Throwable $error) {
            @unlink($temporary);
            $this->error('Backup failed: '.$error->getMessage());
            Log::error('Database backup failed during encryption', ['exception' => $error]);

            return self::FAILURE;
        }

        $removed = $this->prune($directory, (int) ($this->option('keep') ?: config('backups.keep')));

        $this->info(sprintf(
            'Encrypted %s backup written to %s (%.1f KB).%s',
            $driver,
            $archive,
            filesize($archive) / 1024,
            $removed > 0 ? ' Pruned '.$removed.' old archive(s).' : '',
        ));

        Log::info('Database backup created', [
            'file' => basename($archive),
            'driver' => $driver,
            'bytes' => filesize($archive),
            'pruned' => $removed,
        ]);

        return self::SUCCESS;
    }

    private function prune(string $directory, int $keep): int
    {
        $archives = glob(rtrim($directory, '/\\').DIRECTORY_SEPARATOR.'barangay-*.brgbkp') ?: [];
        rsort($archives);

        $removed = 0;
        foreach (array_slice($archives, max(1, $keep)) as $stale) {
            if (@unlink($stale)) {
                $removed++;
            }
        }

        return $removed;
    }
}
