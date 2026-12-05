<?php

namespace App\Actions\MagicLink;

use App\Enums\RecordingDownloadLinkSource;
use App\Models\Performance;
use App\Models\User;
use App\Services\RecordingDownloadStreamer;
use Illuminate\Http\Response;
use MagicLink\Actions\ActionAbstract;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What a recording download link does when followed: hand over the night's
 * video to whoever holds the link, logged in or not.
 *
 * The link names the night rather than one file, so a recording the crew
 * re-links after the link went out is the one it serves. It also remembers
 * whom it was made for or by, which is who every download through it is put
 * down to in the audit trail.
 *
 * Only scalars are kept: the package refuses to unserialise any object it was
 * not told to trust.
 */
class DownloadPerformanceRecording extends ActionAbstract
{
    public function __construct(
        public readonly int $performanceId,
        public readonly ?int $userId,
        public readonly string $source,
    ) {}

    /**
     * Execute Action.
     */
    public function run(): Response|StreamedResponse
    {
        return app(RecordingDownloadStreamer::class)->stream(
            request(),
            Performance::find($this->performanceId),
            $this,
        );
    }

    /**
     * The id of the magic link carrying this action.
     */
    public function magicLinkId(): ?string
    {
        return $this->magiclinkId;
    }

    /**
     * Whom the link was made for (a letter's recipient) or by (whoever copied
     * it), while that account still exists.
     */
    public function user(): ?User
    {
        return $this->userId === null ? null : User::find($this->userId);
    }

    public function linkSource(): RecordingDownloadLinkSource
    {
        return RecordingDownloadLinkSource::from($this->source);
    }
}
