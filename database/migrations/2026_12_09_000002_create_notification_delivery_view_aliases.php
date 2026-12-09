<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['resident_notification_deliveries', 'notification_logs', 'resident_notification_logs', 'notification_delivery_records'] as $view) {
            if (! Schema::hasTable($view)) {
                DB::statement("CREATE VIEW {$view} AS SELECT * FROM notification_deliveries");
            }
        }
    }

    public function down(): void
    {
        foreach (['resident_notification_deliveries', 'notification_logs', 'resident_notification_logs', 'notification_delivery_records'] as $view) {
            DB::statement("DROP VIEW IF EXISTS {$view}");
        }
    }
};