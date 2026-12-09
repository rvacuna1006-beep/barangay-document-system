<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Encrypted values need room for the ciphertext envelope. */
    private array $columns = [
        'residents' => ['date_of_birth', 'religion', 'occupation', 'contact_number', 'email', 'address', 'precinct', 'sector_notes'],
        'blotter_cases' => ['incident_location'],
        'blotter_parties' => ['name', 'address', 'contact_number', 'notes'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $definition = $blueprint->text($column);
                    if ($column !== 'name') {
                        $definition->nullable();
                    }
                    $definition->change();
                }
            });
        }

        $this->transform('encrypt');
    }

    public function down(): void
    {
        $this->transform('decrypt');

        Schema::table('residents', function (Blueprint $blueprint) {
            $blueprint->string('religion', 80)->nullable()->change();
            $blueprint->string('occupation', 120)->nullable()->change();
            $blueprint->string('contact_number', 25)->nullable()->change();
            $blueprint->string('email', 254)->nullable()->change();
            $blueprint->text('address')->nullable()->change();
            $blueprint->string('precinct', 50)->nullable()->change();
            $blueprint->text('sector_notes')->nullable()->change();
            $blueprint->date('date_of_birth')->nullable()->change();
        });

        Schema::table('blotter_cases', function (Blueprint $blueprint) {
            $blueprint->string('incident_location', 255)->nullable()->change();
        });

        Schema::table('blotter_parties', function (Blueprint $blueprint) {
            $blueprint->string('name', 200)->change();
            $blueprint->string('address', 255)->nullable()->change();
            $blueprint->string('contact_number', 25)->nullable()->change();
            $blueprint->text('notes')->nullable()->change();
        });
    }

    private function transform(string $direction): void
    {
        foreach ($this->columns as $table => $columns) {
            DB::table($table)->orderBy('id')->chunkById(200, function ($rows) use ($table, $columns, $direction) {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $column) {
                        $value = $row->{$column} ?? null;

                        if ($value === null || $value === '') {
                            continue;
                        }

                        if ($direction === 'encrypt') {
                            if (! $this->isEncrypted($value)) {
                                $updates[$column] = Crypt::encryptString((string) $value);
                            }
                        } elseif ($this->isEncrypted($value)) {
                            $updates[$column] = Crypt::decryptString($value);
                        }
                    }

                    if ($updates !== []) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
        }
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
};