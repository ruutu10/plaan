<?php

namespace App\Events;

use App\Enums\RecordingDownloadLinkSource;
use App\Models\PerformanceRecording;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Somebody began taking a copy of a night's video out of the house's library,
 * through a download link.
 *
 * Fired once per download: a download picked up again after a dropped
 * connection is the same copy, and is not news.
 *
 * Whoever holds a link may use it, so the person actually downloading is not
 * known. What is known is whom the link was made for or by — `$linkUser` —
 * and, when the browser happens to be logged in here, whose session it is.
 */
class PerformanceRecordingDownloadStarted
{
    use Dispatchable;

    public function __construct(
        public PerformanceRecording $recording,
        public ?User $linkUser,
        public ?User $loggedInUser,
        public ?string $magicLinkId,
        public RecordingDownloadLinkSource $source,
        public ?string $ipAddress,
        public ?string $userAgent,
    ) {
        //
    }
}
