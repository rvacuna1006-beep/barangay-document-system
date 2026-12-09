<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('barangay_settings', function (Blueprint $table) {
            $table->string('qr_public_url', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('barangay_settings', fn (Blueprint $table) => $table->dropColumn('qr_public_url'));
    }
};
