<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_issuances', function (Blueprint $table) {
            // A request may now have several issuances (a voided one and its replacement).
            $table->dropUnique('document_issuances_document_request_id_unique');
            $table->index('document_request_id');

            $table->string('control_number', 40)->nullable()->unique();
            $table->string('verification_token', 64)->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->foreignId('superseded_by_id')->nullable()->constrained('document_issuances')->nullOnDelete();
            $table->foreignId('reissued_from_id')->nullable()->constrained('document_issuances')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('document_issuances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('superseded_by_id');
            $table->dropConstrainedForeignId('reissued_from_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['control_number', 'verification_token', 'voided_at', 'void_reason']);
            $table->dropIndex(['document_request_id']);
            $table->unique('document_request_id');
        });
    }
};
