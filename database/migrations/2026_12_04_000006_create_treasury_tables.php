<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-service fee schedule. Old rows stay for audit; the latest row whose
        // effective_from has passed is the fee in force.
        Schema::create('service_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('effective_from');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['document_type_id', 'effective_from']);
        });

        // Official receipt series, e.g. code "A" issuing A-000001, A-000002...
        Schema::create('receipt_series', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 80);
            $table->unsignedBigInteger('next_number')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained()->cascadeOnDelete();
            $table->decimal('assessed_amount', 10, 2);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('waived_amount', 10, 2)->default(0);
            $table->string('waiver_basis', 20)->nullable();
            $table->string('waiver_reason', 300)->nullable();
            $table->string('method', 20)->nullable();
            $table->string('reference', 80)->nullable();
            $table->timestamp('paid_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['document_request_id', 'voided_at']);
        });

        Schema::create('official_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_series_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('receipt_number', 32)->unique();
            $table->decimal('amount', 10, 2);
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payor_name', 200);
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('receipt_series');
        Schema::dropIfExists('service_fees');
    }
};
