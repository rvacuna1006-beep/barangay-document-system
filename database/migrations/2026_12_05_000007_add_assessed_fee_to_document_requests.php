<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The fee charged is frozen on the request at approval (or at the first
        // collection when no fee existed then), so a later price change never
        // rewrites the balance of a request already in process.
        Schema::table('document_requests', function (Blueprint $table) {
            $table->decimal('assessed_fee', 10, 2)->nullable()->after('document_type_id');
        });

        // Existing decided requests keep the amount that was in force when they
        // were approved, so the first run of the new code does not reprice them.
        $feesByType = DB::table('service_fees')
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get(['document_type_id', 'amount', 'effective_from'])
            ->groupBy('document_type_id');

        if ($feesByType->isEmpty()) {
            return;
        }

        DB::table('document_requests')
            ->whereIn('status', ['approved', 'ready_for_release', 'released'])
            ->orderBy('id')
            ->chunkById(200, function ($requests) use ($feesByType) {
                foreach ($requests as $request) {
                    $fees = $feesByType->get($request->document_type_id);

                    if (! $fees) {
                        continue;
                    }

                    $cutoff = $request->approved_at
                        ? substr((string) $request->approved_at, 0, 10)
                        : now()->toDateString();

                    $chosen = null;

                    foreach ($fees as $fee) {
                        if (substr((string) $fee->effective_from, 0, 10) <= $cutoff) {
                            $chosen = $fee;
                        }
                    }

                    if ($chosen) {
                        DB::table('document_requests')
                            ->where('id', $request->id)
                            ->update(['assessed_fee' => $chosen->amount]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropColumn('assessed_fee');
        });
    }
};
