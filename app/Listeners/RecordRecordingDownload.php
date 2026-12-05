<?php

namespace App\Listeners;

use App\Events\PerformanceRecordingDownloadStarted;
use Illuminate\Support\Facades\Log;

/**
 * File who took a copy of a recording: once it has left the library, the audit
 * trail is the only record of where it went.
 *
 * Put down to whomever the link was made for or by — the only name a link
 * that may have been passed on can vouch for.
 */
class RecordRecordingDownload
{
    public function handle(PerformanceRecordingDownloadStarted $event): void
    {
        $properties = [
            'magic_link_id' => $event->magicLinkId,
            'source' => $event->source->value,
            'ip' => $event->ipAddress,
            'user_agent' => $event->userAgent,
            'logged_in_user_id' => $event->loggedInUser?->id,
        ];

        Log::info('A performance recording download started', [
            'recording_id' => $event->recording->id,
            'performance_id' => $event->recording->performance_id,
            'link_user_id' => $event->linkUser?->id,
            ...$properties,
        ]);

        activity()
            ->performedOn($event->recording)
            ->causedBy($event->linkUser)
            ->event('recording_downloaded')
            ->withProperties($properties)
            ->log(sprintf(
                'Performance recording downloaded via a link issued to %s',
                $event->linkUser->name ?? 'a removed user',
            ));
    }
}
