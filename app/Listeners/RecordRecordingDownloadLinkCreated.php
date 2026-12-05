<?php

namespace App\Listeners;

use App\Actions\BuildRecordingDownloadLink;
use App\Events\RecordingDownloadLinkCreated;
use Illuminate\Support\Facades\Log;

/**
 * File every download link made, against the recording it opens, so a link
 * found in the wild can be traced to whom it was made for or by.
 */
class RecordRecordingDownloadLinkCreated
{
    public function handle(RecordingDownloadLinkCreated $event): void
    {
        $recording = $event->performance->recording;

        $properties = [
            'magic_link_id' => $event->magicLink->getKey(),
            'source' => $event->source->value,
            'expires_at' => BuildRecordingDownloadLink::expiresAt($event->magicLink)?->toIso8601String(),
        ];

        Log::info('A recording download link was created', [
            'performance_id' => $event->performance->getKey(),
            'recording_id' => $recording?->id,
            'user_id' => $event->user->id,
            ...$properties,
        ]);

        activity()
            ->performedOn($recording ?? $event->performance)
            ->causedBy($event->user)
            ->event('recording_download_link_created')
            ->withProperties($properties)
            ->log(sprintf('Recording download link created for %s', $event->user->name));
    }
}
