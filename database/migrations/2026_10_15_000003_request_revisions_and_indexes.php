<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->unsignedSmallInteger('revision_count')->default(0);
            $table->index(['status', 'created_at'], 'request_status_created_idx');
        });
        Schema::table('document_issuances', function (Blueprint $table) {
            // Freeze the approved print content so later template edits cannot rewrite issued records.
            $table->longText('snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('document_issuances', fn (Blueprint $table) => $table->dropColumn('snapshot'));
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropIndex('request_status_created_idx');
            $table->dropColumn('revision_count');
        });
    }
};
