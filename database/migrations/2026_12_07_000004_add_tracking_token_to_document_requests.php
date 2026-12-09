<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            // The raw tracking token must be available to build the resident's
            // status link; it is encrypted at rest and never serialized.
            $table->longText('tracking_token')->nullable()->after('tracking_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropColumn('tracking_token');
        });
    }
};