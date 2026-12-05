<?php

namespace App\Http\Resources;

use App\Actions\BuildRecordingDownloadLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use MagicLink\MagicLink;

/**
 * A freshly made recording download link, as the copy button reads it.
 *
 * @property-read MagicLink $resource
 */
class RecordingDownloadLink extends JsonResource
{
    /**
     * Shown to the person who asked for it, and to nobody else.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array{url: string, expiresAt: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->resource->url,
            'expiresAt' => BuildRecordingDownloadLink::expiresAt($this->resource)?->toIso8601String(),
        ];
    }
}
