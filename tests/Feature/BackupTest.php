<?php

namespace Tests\Feature;

use App\Support\BackupEncrypter;
use App\Support\DatabaseDumper;
use RuntimeException;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = storage_path('framework/testing/backups-'.uniqid());
        config([
            'backups.path' => $this->directory,
            'backups.passphrase' => 'a-test-passphrase-with-32-chars',
            'backups.keep' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->directory);
        parent::tearDown();
    }

    private function fakeDumper(string $payload = 'FAKE-DATABASE-PAYLOAD'): DatabaseDumper
    {
        return new class($payload) extends DatabaseDumper
        {
            public function __construct(private readonly string $payload) {}

            public function driver(): string
            {
                return self::SQLITE;
            }

            public function dump(): string
            {
                return $this->payload;
            }
        };
    }

    public function test_archives_round_trip_and_reject_tampering_or_a_wrong_passphrase(): void
    {
        $plain = random_bytes(64).'restorable payload';
        $archive = BackupEncrypter::encrypt($plain, 'a-test-passphrase-with-32-chars');

        $this->assertNotSame($plain, $archive);
        $this->assertSame($plain, BackupEncrypter::decrypt($archive, 'a-test-passphrase-with-32-chars'));

        $tampered = $archive;
        $tampered[strlen($tampered) - 1] = chr(ord($tampered[strlen($tampered) - 1]) ^ 1);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('wrong passphrase, or the archive was altered');
        BackupEncrypter::decrypt($tampered, 'a-test-passphrase-with-32-chars');
    }

    public function test_wrong_passphrase_cannot_open_an_archive(): void
    {
        $archive = BackupEncrypter::encrypt('payload', 'a-test-passphrase-with-32-chars');

        $this->expectException(RuntimeException::class);
        BackupEncrypter::decrypt($archive, 'a-different-passphrase-here');
    }

    public function test_backup_command_writes_an_encrypted_archive_and_prunes_old_ones(): void
    {
        $this->app->instance(DatabaseDumper::class, $this->fakeDumper());
        @mkdir($this->directory, 0750, true);

        foreach ([1, 2, 3] as $day) {
            file_put_contents(
                $this->directory.'/barangay-sqlite-2020-01-0'.$day.'-010000.brgbkp',
                'stale archive',
            );
        }

        $this->artisan('barangay:backup')->assertSuccessful();

        $archives = glob($this->directory.'/barangay-*.brgbkp') ?: [];
        $this->assertCount(2, $archives, 'Retention should keep only the configured number of archives.');

        rsort($archives);
        $newest = $archives[0];
        $this->assertStringStartsWith('BRGBKP1', (string) file_get_contents($newest));

        config(['backups.passphrase' => '']);
        $content = file_get_contents($newest);
        config(['backups.passphrase' => 'a-test-passphrase-with-32-chars']);

        $this->assertSame(
            'FAKE-DATABASE-PAYLOAD',
            BackupEncrypter::decrypt($content, 'a-test-passphrase-with-32-chars'),
        );
    }

    public function test_backup_command_refuses_to_run_without_a_passphrase(): void
    {
        config(['backups.passphrase' => 'too-short']);
        $this->app->instance(DatabaseDumper::class, $this->fakeDumper());

        $this->artisan('barangay:backup')->assertFailed();

        $this->assertSame([], glob($this->directory.'/barangay-*') ?: []);
    }

    public function test_decrypt_command_writes_a_dump_and_will_not_overwrite_by_default(): void
    {
        @mkdir($this->directory, 0750, true);
        $archive = $this->directory.'/barangay-sqlite-2026-01-01-010000.brgbkp';
        file_put_contents($archive, BackupEncrypter::encrypt('decrypted-dump', 'a-test-passphrase-with-32-chars'));

        $this->artisan('barangay:backup:decrypt', ['archive' => $archive])->assertSuccessful();

        $output = $this->directory.'/barangay-sqlite-2026-01-01-010000.sqlite';
        $this->assertFileExists($output);
        $this->assertSame('decrypted-dump', file_get_contents($output));

        $this->artisan('barangay:backup:decrypt', ['archive' => $archive])->assertFailed();
        $this->artisan('barangay:backup:decrypt', ['archive' => $archive, '--force' => true])->assertSuccessful();
    }

    public function test_decrypt_command_rejects_a_wrong_passphrase(): void
    {
        @mkdir($this->directory, 0750, true);
        $archive = $this->directory.'/barangay-sqlite-2026-01-01-010000.brgbkp';
        file_put_contents($archive, BackupEncrypter::encrypt('secret', 'the-original-passphrase'));

        $this->artisan('barangay:backup:decrypt', ['archive' => $archive])->assertFailed();
        $this->assertFileDoesNotExist($this->directory.'/barangay-sqlite-2026-01-01-010000.sqlite');
    }

    public function test_backup_directory_is_ignored_by_version_control(): void
    {
        $this->assertFileExists(storage_path('app/backups/.gitignore'));
    }
}
