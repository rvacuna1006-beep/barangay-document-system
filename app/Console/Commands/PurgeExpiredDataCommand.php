<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\DocumentRequest;
use App\Support\RequestAnonymizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeExpiredDataCommand extends Command
{
    protected $signature = 'barangay:privacy:purge
                            {--force : Actually delete or anonymize; without it only report}';

    protected $description = 'Enforce the RA 10173 retention schedule (dry run unless --force is given).';

    public function handle(): int
    {
        $releasedBefore = now()->subYears((int) config('privacy.released_request_years'));
        $closedBefore = now()->subMonths((int) config('privacy.closed_request_months'));
        $consentBefore = now()->subYears((int) config('privacy.consent_years'));
        $auditBefore = now()->subYears((int) config('privacy.audit_log_years'));

        $released = DocumentRequest::where('status', 'released')->where('released_at', '<', $releasedBefore);
        $closed = DocumentRequest::whereIn('status', ['rejected', 'voided'])->where('created_at', '<', $closedBefore);
        $consents = ConsentRecord::where('granted_at', '<', $consentBefore);
        $audits = AuditLog::where('created_at', '<', $auditBefore)->where('action', '!=', 'privacy_retention_purged');

        $counts = [
            'released_requests_to_anonymize' => (clone $released)->count(),
            'closed_requests_to_delete' => (clone $closed)->count(),
            'consent_records_to_delete' => $consents->count(),
            'audit_logs_to_delete' => $audits->count(),
        ];

        $this->table(['Action', 'Records'], collect($counts)->map(fn ($count, $action) => [$action, $count])->all());

        if (! $this->option('force')) {
            $this->warn('Dry run only. Re-run with --force to enforce the retention schedule.');
            $this->line('Blotter/KP cases and business permits are legal records and are never purged here.');

            return self::SUCCESS;
        }

        if (array_sum($counts) === 0) {
            $this->info('Nothing is past its retention period.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($released, $closed, $consents, $audits, $counts, $releasedBefore, $closedBefore) {
            $closed->lazyById(200)->each(function (DocumentRequest $request) {
                // Remove dependent rows explicitly so this works on any driver.
                $request->statusLogs()->delete();
                $request->issuances()->delete();
                AuditLog::where('document_request_id', $request->id)->update(['document_request_id' => null]);
                $request->delete();
            });

            $released->lazyById(200)->each(fn (DocumentRequest $request) => RequestAnonymizer::scrub($request));

            $consents->delete();
            $audits->delete();

            AuditLog::create([
                'user_id' => null,
                'action' => 'privacy_retention_purged',
                'details' => $counts + [
                    'released_before' => $releasedBefore->toDateString(),
                    'closed_before' => $closedBefore->toDateString(),
                ],
            ]);
        });

        $this->info('Retention schedule enforced. See the activity log entry "privacy_retention_purged".');

        return self::SUCCESS;
    }
}
