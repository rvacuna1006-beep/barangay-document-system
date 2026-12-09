<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('business_permits', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->char('tracking_token_hash', 64);
            $table->string('business_name', 200);
            $table->string('owner_name', 200);
            $table->text('business_address');
            $table->string('nature_of_business', 200);
            $table->decimal('capitalization', 15, 2)->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->longText('application_data'); // encrypted:array cast
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->string('permit_number', 50)->nullable()->unique();
            $table->string('validity_period', 100)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_permits');
    }
};
