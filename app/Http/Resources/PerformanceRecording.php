<?php

namespace App\Http\Resources;

use App\Actions\BuildRecordingDownloadLink;
use App\Models\Performance as PerformanceModel;
use App\Models\PerformanceRecording as PerformanceRecordingModel;
use App\Services\JellyfinClient;
use App\Services\RecordingFileDetails;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * The video of a played night, as the screens showing that night read it.
 *
 * @property-read PerformanceRecordingModel $resource
 */
class PerformanceRecording extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     url: string,
     *     itemUrl: string|null,
     *     canCreateDownloadLink: bool,
     *     downloadLinkLifetimeDays: int,
     *     file: array{name: string, sizeLabel: string, addedOn: string|null}|null,
     *     syncedAt: string|null,
     *     syncError: string|null,
     *     plotSummary: string|null,
     *     plotSummaryGeneratedAt: string|null,
     *     plotTags: list<string>,
     *     plotSummaryState: 'written'|'waiting'|'abandoned',
     * }
     */
    public function toArray(Request $request): array
    {
        $recording = $this->resource;

        // Whether this reader is one of the crew, asked of the night rather
        // than of the recording: the right to say where a video is and the
        // right to be told a push failed are the same right.
        $isCrew = $recording->performance instanceof PerformanceModel
            && Gate::allows('linkRecording', $recording->performance);

        $canCreateDownloadLink = $recording->item_id !== null
            && $recording->performance instanceof PerformanceModel
            && Gate::allows('createRecordingDownloadLink', $recording->performance);

        $file = $canCreateDownloadLink ? app(RecordingFileDetails::class)->for($recording) : null;

        return [
            // What was pasted, which is what the field holds when it is opened
            // again for correcting.
            'url' => $recording->url,
            // The same episode as the library itself addresses it, which is
            // what a link on a screen should point at: a link pasted in an odd
            // but readable shape still opens the right video. Empty when no
            // library is configured to open it on.
            'itemUrl' => JellyfinClient::itemUrl($recording->item_id),
            // Whether this reader gets the button that copies a download link:
            // that needs an item to fetch as well as the right to hand it out.
            'canCreateDownloadLink' => $canCreateDownloadLink,
            // How long a link made now stays good for, for the note beside it.
            'downloadLinkLifetimeDays' => BuildRecordingDownloadLink::lifetimeDays(),
            // What the link fetches, shown only to whoever may hand it out.
            'file' => $file === null ? null : [
                'name' => $file->name,
                'sizeLabel' => $file->sizeLabel(),
                'addedOn' => $file->addedOnLabel(),
            ],
            'syncedAt' => $recording->synced_at?->toIso8601String(),
            // Kept from everybody but the crew: a group has nothing to do with
            // the media server refusing a write, and nothing it could do about
            // it.
            'syncError' => $isCrew ? $recording->sync_error : null,
            // What happened on stage, for everybody who can open the night —
            // read off the video's subtitles, or corrected by the crew.
            'plotSummary' => $recording->plot_summary,
            'plotSummaryGeneratedAt' => $recording->plot_summary_generated_at?->toIso8601String(),
            // What the night is about in a few words, written with the summary.
            'plotTags' => $recording->plot_tags ?? [],
            // Why there is no summary yet, for the line shown in its place.
            'plotSummaryState' => match (true) {
                filled($recording->plot_summary) => 'written',
                $recording->plot_summary_abandoned_at !== null => 'abandoned',
                default => 'waiting',
            },
        ];
    }
}
