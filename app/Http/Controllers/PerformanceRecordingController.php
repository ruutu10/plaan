<?php

namespace App\Http\Controllers;

use App\Actions\BuildRecordingDownloadLink;
use App\Actions\MagicLink\DownloadPerformanceRecording;
use App\Enums\RecordingDownloadLinkSource;
use App\Http\Resources\RecordingDownloadLink;
use App\Models\Performance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Hands out links that download a night's video with no login.
 *
 * The video itself is served when such a link is followed — see
 * {@see DownloadPerformanceRecording} — so this only
 * makes them, for whoever may open the night or an approved plan for it.
 */
class PerformanceRecordingController extends Controller
{
    public function __construct(private BuildRecordingDownloadLink $buildLink) {}

    /**
     * Make a fresh download link for the night's recording, put down to the
     * user asking for it.
     */
    public function store(Request $request, Performance $performance): RecordingDownloadLink
    {
        Gate::authorize('createRecordingDownloadLink', $performance);

        abort_if($performance->recording?->item_id === null, 404);

        $magicLink = $this->buildLink->handle($performance, $request->user(), RecordingDownloadLinkSource::Copied);

        return RecordingDownloadLink::make($magicLink);
    }
}
