<?php

namespace App\Http\Responses;

use App\Actions\BuildRecordingDownloadLink;
use App\Actions\MagicLink\DownloadPerformanceRecording;
use App\Http\Resources\PerformanceDetails;
use App\Models\Performance;
use App\Services\JellyfinClient;
use App\Services\RecordingFileDetails;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use MagicLink\MagicLink;
use Symfony\Component\HttpFoundation\Response;

/**
 * The download page a recording download link opens: what the video is, whose
 * link it is, and a button that starts the download.
 *
 * Opening it downloads nothing and writes nothing down. Mail and chat services
 * open every link they carry to check or preview it, and they must not start
 * a ten-gigabyte download or a "downloaded" entry in the audit trail.
 */
class RecordingDownloadPage implements Responsable
{
    public function __construct(
        private DownloadPerformanceRecording $link,
        private string $token,
    ) {}

    public function toResponse($request): Response
    {
        $performance = Performance::with(['format', 'recording'])->find($this->link->performanceId);
        $magicLink = MagicLink::find($this->link->magicLinkId());

        $response = Inertia::render('recordings/Download', [
            'token' => $this->token,
            'performance' => $performance === null ? null : $this->performance($request, $performance),
            'file' => $this->file($performance),
            'available' => $this->available($performance),
            'plotTags' => $performance?->recording?->plot_tags ?? [],
            // Typed in by the crew before the model got to them, they are not put
            // down to it.
            'plotTagsAreGenerated' => $performance?->recording?->plot_summary_generated_at !== null,
            'linkHolder' => $this->link->user()?->name,
            'source' => $this->link->linkSource()->value,
            'expiresAt' => $magicLink === null ? null : BuildRecordingDownloadLink::expiresAt($magicLink)?->toIso8601String(),
        ])->toResponse($request);

        // Whoever holds the link may pass it on, but it is nothing for a
        // search engine, and the page it was opened from need not learn it.
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    /**
     * @return array{formatName: string, performer: string, date: string, startTime: string, location: string|null}
     */
    private function performance(Request $request, Performance $performance): array
    {
        $details = PerformanceDetails::make($performance)->toArray($request);

        return [
            'formatName' => $details['formatName'],
            'performer' => $details['performer'],
            'date' => $details['date'],
            'startTime' => $details['startTime'],
            'location' => $details['location'],
        ];
    }

    /**
     * @return array{name: string, sizeLabel: string}|null
     */
    private function file(?Performance $performance): ?array
    {
        $recording = $performance?->recording;

        if ($recording === null) {
            return null;
        }

        $file = app(RecordingFileDetails::class)->for($recording);

        return $file === null ? null : ['name' => $file->name, 'sizeLabel' => $file->sizeLabel()];
    }

    private function available(?Performance $performance): bool
    {
        return $performance?->recording?->item_id !== null && JellyfinClient::isConfigured();
    }
}
