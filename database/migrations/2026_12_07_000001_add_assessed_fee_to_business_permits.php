<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_permits', function (Blueprint $table) {
            $table->decimal('assessed_fee', 15, 2)->nullable()->after('capitalization');
        });
    }

    public function down(): void
    {
        Schema::table('business_permits', function (Blueprint $table) {
            $table->dropColumn('assessed_fee');
        });
    }
};