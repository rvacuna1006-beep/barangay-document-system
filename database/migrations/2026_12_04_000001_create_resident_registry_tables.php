<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puroks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('type', 16)->default('purok'); // purok | sitio
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('household_number', 32)->unique();
            $table->foreignId('purok_id')->nullable()->constrained()->nullOnDelete();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purok_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('suffix', 30)->nullable();
            $table->string('sex', 10)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('civil_status', 20)->nullable();
            $table->string('nationality', 80)->nullable();
            $table->string('religion', 80)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('contact_number', 25)->nullable();
            $table->string('email', 254)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_household_head')->default(false);
            $table->boolean('is_registered_voter')->default(false);
            $table->string('precinct', 50)->nullable();
            $table->boolean('is_senior_citizen')->default(false);
            $table->boolean('is_pwd')->default(false);
            $table->boolean('is_solo_parent')->default(false);
            $table->boolean('is_4ps')->default(false);
            $table->boolean('is_indigent')->default(false);
            $table->string('residency_status', 20)->default('active');
            $table->timestamp('data_privacy_consent_at')->nullable();
            $table->string('consent_source', 20)->nullable();
            $table->text('sector_notes')->nullable();
            $table->timestamps();
            $table->index(['last_name', 'first_name']);
            $table->index(['purok_id', 'residency_status']);
        });

        Schema::table('document_requests', function (Blueprint $table) {
            // Optional link to a registry record; online applicants are not required to exist in it.
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 16)->default('online'); // online | walk_in
        });
    }

    public function down(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resident_id');
            $table->dropColumn('source');
        });
        Schema::dropIfExists('residents');
        Schema::dropIfExists('households');
        Schema::dropIfExists('puroks');
    }
};
