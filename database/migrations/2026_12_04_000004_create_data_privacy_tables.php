<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versioned privacy notice: text is never edited in place, only superseded.
        Schema::create('privacy_notice_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20)->unique();
            $table->string('title', 150);
            $table->text('body');
            $table->string('summary', 300)->nullable();
            $table->timestamp('effective_at');
            $table->boolean('is_active')->default(false)->index();
            $table->string('content_hash', 64);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Ledger of who consented, to which notice version, when and through which channel.
        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('privacy_notice_version_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('document_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_name', 200);
            $table->string('subject_contact', 50)->nullable();
            $table->string('subject_email', 254)->nullable();
            $table->string('purpose', 200)->nullable();
            $table->string('lawful_basis', 60)->default('Consent');
            $table->string('source', 20); // online | walk_in | registry
            $table->string('notice_hash', 64);
            $table->timestamp('granted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['resident_id', 'granted_at']);
            $table->index(['document_request_id']);
        });

        // Designated Data Protection Officer (RA 10173 s.21).
        Schema::create('data_protection_officers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('title', 150)->default('Data Protection Officer');
            $table->string('email', 254);
            $table->string('phone', 50)->nullable();
            $table->date('designated_at');
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Log of data-subject requests (access/export and erasure/blocking).
        Schema::create('data_subject_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_name', 200);
            $table->string('type', 20); // export | erasure
            $table->string('status', 20)->default('completed'); // completed | refused
            $table->text('reason')->nullable();
            $table->text('outcome')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['resident_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_subject_requests');
        Schema::dropIfExists('data_protection_officers');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('privacy_notice_versions');
    }
};
