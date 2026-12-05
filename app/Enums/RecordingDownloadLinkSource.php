<?php

namespace App\Enums;

/**
 * How a recording download link came to exist: written into the letter
 * announcing the video, or copied from a screen by somebody who may open it.
 */
enum RecordingDownloadLinkSource: string
{
    case Email = 'email';
    case Copied = 'copied';
}
