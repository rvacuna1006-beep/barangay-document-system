<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('business_permit_id')->nullable()->after('document_request_id')->constrained('business_permits')->nullOnDelete();
            $table->foreignId('document_request_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['business_permit_id']);
            $table->dropColumn('business_permit_id');
            $table->foreignId('document_request_id')->nullable(false)->change();
        });
    }
};