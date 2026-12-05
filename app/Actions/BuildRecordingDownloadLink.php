<?php

namespace App\Actions;

use App\Actions\MagicLink\DownloadPerformanceRecording;
use App\Enums\RecordingDownloadLinkSource;
use App\Events\RecordingDownloadLinkCreated;
use App\Models\Performance;
use App\Models\User;
use Carbon\CarbonImmutable;
use MagicLink\MagicLink;

/**
 * A link that downloads a night's video with no login: the link itself is the
 * key, so anybody it is passed on to may use it until it runs out.
 *
 * It may be followed any number of times — a ten-gigabyte download resumed
 * after a dropped connection is another visit, and a letter forwarded around
 * a group is several more.
 */
class BuildRecordingDownloadLink
{
    /**
     * @param  User  $user  whom the link is made for (a letter's recipient) or
     *                      by (whoever copied it); every download through it is
     *                      put down to them
     */
    public function handle(Performance $performance, User $user, RecordingDownloadLinkSource $source): MagicLink
    {
        $action = new DownloadPerformanceRecording($performance->id, $user->id, $source->value);

        $magicLink = MagicLink::create($action, lifetime: self::lifetimeDays() * 24 * 60, numMaxVisits: null);

        RecordingDownloadLinkCreated::dispatch($magicLink, $performance, $user, $source);

        return $magicLink;
    }

    /**
     * When a link runs out. The package casts nothing, so the column comes
     * back as a Carbon on a fresh link and as a string on a loaded one.
     */
    public static function expiresAt(MagicLink $magicLink): ?CarbonImmutable
    {
        $availableAt = $magicLink->getAttribute('available_at');

        return $availableAt === null ? null : CarbonImmutable::parse($availableAt);
    }

    /**
     * How many days a new link stays good for.
     */
    public static function lifetimeDays(): int
    {
        return max(1, (int) config('services.jellyfin.download_link_lifetime_days'));
    }
}
