<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

/**
 * Produces a restorable payload for the configured database.
 *
 * SQLite returns the raw database file (restore = copy it back), while MySQL
 * and PostgreSQL return a SQL script produced by their native dump tools.
 */
class DatabaseDumper
{
    public const SQLITE = 'sqlite';

    public const MYSQL = 'mysql';

    public const POSTGRES = 'pgsql';

    public function driver(): string
    {
        $driver = (string) config('database.default');

        return $driver === 'mariadb' ? self::MYSQL : $driver;
    }

    public function dump(): string
    {
        $connection = (array) config('database.connections.'.config('database.default'), []);

        return match ($this->driver()) {
            self::SQLITE => $this->sqlite($connection),
            self::MYSQL => $this->mysql($connection),
            self::POSTGRES => $this->postgres($connection),
            default => throw new RuntimeException('No backup method is available for the ['.config('database.default').'] database driver.'),
        };
    }

    private function sqlite(array $connection): string
    {
        $database = (string) ($connection['database'] ?? '');
        if ($database === ':memory:' || $database === '' || ! is_file($database)) {
            throw new RuntimeException('Backups need a file-based SQLite database.');
        }

        $snapshot = tempnam(sys_get_temp_dir(), 'barangay-backup-');
        if ($snapshot === false) {
            throw new RuntimeException('Could not create a temporary file for the SQLite snapshot.');
        }
        @unlink($snapshot); // VACUUM INTO requires a path that does not exist yet.

        try {
            // A consistent snapshot even while staff are using the system.
            DB::connection()->statement("VACUUM INTO '".str_replace("'", "''", $snapshot)."'");
            $payload = file_get_contents($snapshot);
            if ($payload === false) {
                throw new RuntimeException('The SQLite snapshot could not be read.');
            }

            return $payload;
        } catch (Throwable $error) {
            // Very old SQLite builds cannot VACUUM INTO; a plain copy still restores.
            $payload = @file_get_contents($database);
            if ($payload !== false) {
                return $payload;
            }

            throw new RuntimeException('SQLite backup failed: '.$error->getMessage(), 0, $error);
        } finally {
            @unlink($snapshot);
        }
    }

    private function mysql(array $connection): string
    {
        $command = [
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? '3306'),
            '--user='.($connection['username'] ?? ''),
            (string) ($connection['database'] ?? ''),
        ];

        $result = Process::timeout(600)
            ->env(['MYSQL_PWD' => (string) ($connection['password'] ?? '')])
            ->run($command);

        if ($result->failed() || trim($result->output()) === '') {
            throw new RuntimeException('mysqldump failed: '.trim($result->errorOutput() ?: 'no output produced'));
        }

        return $result->output();
    }

    private function postgres(array $connection): string
    {
        $command = [
            'pg_dump',
            '--no-owner',
            '--no-privileges',
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? '5432'),
            '--username='.($connection['username'] ?? ''),
            (string) ($connection['database'] ?? ''),
        ];

        $result = Process::timeout(600)
            ->env(['PGPASSWORD' => (string) ($connection['password'] ?? '')])
            ->run($command);

        if ($result->failed() || trim($result->output()) === '') {
            throw new RuntimeException('pg_dump failed: '.trim($result->errorOutput() ?: 'no output produced'));
        }

        return $result->output();
    }
}
