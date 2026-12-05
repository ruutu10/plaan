<?php

namespace App\Http\Controllers;

use App\Actions\BuildRecordingDownloadLink;
use App\Actions\MagicLink\DownloadPerformanceRecording;
use App\Http\Responses\RecordingDownloadStartResponse;
use App\Models\Performance;
use App\Services\JellyfinClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use MagicLink\MagicLink;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The download itself, begun from the download page a recording download link
 * opens.
 *
 * Pressing the page's button asks {@see store()} for a short-lived signed
 * address, which the browser then fetches with an ordinary GET: a POST is what
 * keeps link checkers in mail and chat services from starting a download, and
 * a GET is what lets a dropped ten-gigabyte download be resumed.
 */
class RecordingDownloadController extends Controller
{
    /**
     * How long a signed download address stays good: long enough to resume a
     * download the next day, never past the link it came from.
     */
    private const SIGNED_URL_HOURS = 24;

    /**
     * Hand the download page a signed address to fetch the video from.
     */
    public function store(string $token): RecordingDownloadStartResponse
    {
        $magicLink = MagicLink::getValidMagicLinkByToken($token);

        if ($magicLink === null) {
            return MagicLink::getMagicLinkByToken($token) === null
                ? RecordingDownloadStartResponse::refused(404, 'Seda linki pole olemas.')
                : RecordingDownloadStartResponse::refused(410, 'See link ei kehti enam. Küsi uus link inimeselt, kes selle sulle saatis.');
        }

        $link = $magicLink->action;

        if (! $link instanceof DownloadPerformanceRecording) {
            return RecordingDownloadStartResponse::refused(404, 'Seda linki pole olemas.');
        }

        $recording = Performance::find($link->performanceId)?->recording;

        if ($recording?->item_id === null || ! JellyfinClient::isConfigured()) {
            return RecordingDownloadStartResponse::refused(404, 'Selle etenduse salvestust pole enam saadaval.');
        }

        $expiresAt = CarbonImmutable::now()->addHours(self::SIGNED_URL_HOURS);
        $linkExpiresAt = BuildRecordingDownloadLink::expiresAt($magicLink);

        if ($linkExpiresAt !== null && $linkExpiresAt->lessThan($expiresAt)) {
            $expiresAt = $linkExpiresAt;
        }

        return RecordingDownloadStartResponse::ready(
            URL::temporarySignedRoute('recording-downloads.show', $expiresAt, ['magicLink' => $magicLink->id]),
        );
    }

    /**
     * Stream the video to a browser holding a signed address from {@see store()}.
     */
    public function show(Request $request, string $magicLink): Response|StreamedResponse
    {
        // Most likely a download resumed after its address ran out: the link it
        // came from may well still be good for a fresh one.
        if (! $request->hasValidSignature()) {
            return $this->invalid(
                expired: true,
                message: 'Selle allalaadimise aadress on aegunud. Ava uuesti link, mille said, ja alusta allalaadimist sealt.',
            );
        }

        $found = MagicLink::find($magicLink);
        $link = $found?->action;

        // A link deleted since is how one is taken back before it runs out.
        if (! $link instanceof DownloadPerformanceRecording) {
            return $this->invalid(expired: false);
        }

        return $link->stream($request);
    }

    private function invalid(bool $expired, ?string $message = null): Response
    {
        return response()->view('errors.magic-link-invalid', ['expired' => $expired, 'message' => $message], $expired ? 410 : 404);
    }
}
