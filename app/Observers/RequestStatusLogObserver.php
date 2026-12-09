<?php

namespace App\Observers;

use App\Jobs\SendResidentStatusNotification;
use App\Models\RequestStatusLog;

class RequestStatusLogObserver
{
    public function created(RequestStatusLog $log): void
    {
        if (! config('resident_notifications.enabled')) {
            return;
        }

        if ($log->from_status === $log->to_status) {
            return;
        }

        if (! in_array($log->to_status, config('resident_notifications.statuses', []), true)) {
            return;
        }

        $channels = array_values(array_intersect(
            config('resident_notifications.channels', []),
            ['sms', 'email'],
        ));

        foreach ($channels as $channel) {
            SendResidentStatusNotification::dispatch(
                $log->document_request_id,
                $log->to_status,
                $channel,
                $log->note,
            )->onQueue(config('resident_notifications.queue', 'default'));
        }
    }
}