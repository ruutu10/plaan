<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

/**
 * What the download page's button is answered with: where the browser goes
 * to fetch the video, or why it cannot.
 */
class RecordingDownloadStartResponse implements Responsable
{
    private function __construct(
        private int $status,
        private ?string $url,
        private ?string $message,
    ) {}

    /**
     * The download may begin at this short-lived address.
     */
    public static function ready(string $url): self
    {
        return new self(200, $url, null);
    }

    /**
     * The download cannot begin, said in words fit for the page.
     */
    public static function refused(int $status, string $message): self
    {
        return new self($status, null, $message);
    }

    public function toResponse($request): JsonResponse
    {
        return response()->json(
            $this->url === null ? ['message' => $this->message] : ['url' => $this->url],
            $this->status,
        );
    }
}
