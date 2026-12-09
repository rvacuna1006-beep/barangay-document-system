<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('staff')->index();
            $table->boolean('is_active')->default(false);
        });

        Schema::create('barangay_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Barangay Name Not Configured');
            $table->boolean('accepting_requests')->default(false);
            $table->string('municipality')->nullable();
            $table->string('province')->nullable();
            $table->text('office_address')->nullable();
            $table->string('signatory_name')->nullable();
            $table->string('signatory_title')->default('Punong Barangay');
            $table->text('privacy_notice')->nullable();
            $table->timestamps();
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_printable')->default(true);
            $table->json('extra_fields')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->text('footer')->nullable();
            $table->timestamps();
        });

        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->char('tracking_token_hash', 64);
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->longText('personal_data'); // Laravel encrypted:array cast (APP_KEY required).
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('privacy_accepted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->text('staff_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['document_type_id','created_at']);
        });

        Schema::create('request_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('document_issuances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('printed_at')->nullable();
            $table->unsignedInteger('print_count')->default(0);
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('document_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('document_issuances');
        Schema::dropIfExists('request_status_logs');
        Schema::dropIfExists('document_requests');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('barangay_settings');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'is_active']));
    }
};
