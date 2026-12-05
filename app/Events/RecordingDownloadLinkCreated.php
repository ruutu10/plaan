<?php

namespace App\Events;

use App\Enums\RecordingDownloadLinkSource;
use App\Models\Performance;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use MagicLink\MagicLink;

/**
 * A link that downloads a night's video without a login was made — for the
 * recipient of the letter announcing it, or by somebody copying one off a
 * screen. Anybody holding it may download, so when one turns up where it
 * should not, this is where it can be traced back to.
 */
class RecordingDownloadLinkCreated
{
    use Dispatchable;

    public function __construct(
        public MagicLink $magicLink,
        public Performance $performance,
        public User $user,
        public RecordingDownloadLinkSource $source,
    ) {
        //
    }
}
