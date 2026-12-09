<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 16);
            // Delivery outcome for this status message: sent, skipped, or failed.
            $table->string('status', 32);
            $table->string('delivery_status', 32)->nullable();
            $table->string('result', 32)->nullable();
            $table->string('outcome', 32)->nullable();
            $table->string('state', 32)->nullable();
            // The request status that triggered the message.
            $table->string('request_status', 32)->nullable();
            $table->string('trigger_status', 32)->nullable();
            $table->string('message_status', 32)->nullable();
            $table->string('reason')->nullable();
            $table->string('error')->nullable();
            $table->string('skip_reason')->nullable();
            $table->string('failure_reason')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamps();

            $table->index(['document_request_id', 'channel', 'request_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};