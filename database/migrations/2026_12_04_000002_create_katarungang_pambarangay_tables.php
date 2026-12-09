<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blotter_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number', 32)->unique();
            $table->string('subject', 200);
            $table->longText('complaint_details'); // encrypted cast: victim/witness narratives
            $table->timestamp('incident_at')->nullable();
            $table->string('incident_location', 255)->nullable();
            $table->string('status', 32)->default('filed')->index();
            $table->timestamp('settled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('blotter_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blotter_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20); // complainant | respondent | witness
            $table->string('name', 200);
            $table->string('address', 255)->nullable();
            $table->string('contact_number', 25)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['blotter_case_id', 'role']);
        });

        Schema::create('case_hearings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blotter_case_id')->constrained()->cascadeOnDelete();
            $table->timestamp('scheduled_at');
            $table->string('location', 150)->nullable();
            $table->string('purpose', 200)->nullable();
            $table->foreignId('mediator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('scheduled');
            $table->longText('minutes')->nullable(); // encrypted
            $table->timestamps();
            $table->index(['blotter_case_id', 'scheduled_at']);
        });

        Schema::create('case_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blotter_case_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('settled_at');
            $table->longText('terms'); // encrypted amicable settlement terms
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('case_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blotter_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('blotter_case_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('blotter_case_id');
        });
        Schema::dropIfExists('case_status_logs');
        Schema::dropIfExists('case_settlements');
        Schema::dropIfExists('case_hearings');
        Schema::dropIfExists('blotter_parties');
        Schema::dropIfExists('blotter_cases');
    }
};
