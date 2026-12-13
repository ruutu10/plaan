<?php

namespace App\Console\Commands;

use App\Models\Performance;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Clear away the drafts whose night went by without anybody confirming it.
 *
 * A draft is a claim the Planka import read off a card. Once its date is a week
 * gone with nobody having vouched for it, the night either never happened or
 * happened without the house's books — either way there is nothing left to
 * review, and it only clutters the admin's list of what still needs a look.
 *
 * The delete is soft on purpose: the import checks its duplicates against
 * trashed performances too, so a soft-deleted draft stays gone, where a hard
 * delete would let the next import register the same card all over again. An
 * admin can still restore one put aside by mistake.
 */
#[Signature('performances:prune-drafts
    {--days=7 : Delete drafts whose date is more than this many days in the past}
    {--dry-run : Name the drafts that would be deleted without touching anything}')]
#[Description('Delete draft performances never confirmed whose date has long passed.')]
class PruneStaleDraftPerformances extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);

        $deleted = 0;

        // Keyset pagination: the soft delete drops each row out of the query's
        // result set, so an offset-based `chunk()` would skip rows.
        Performance::query()
            ->staleDraft($cutoff)
            ->excludingPlaceholder()
            ->with('format')
            ->lazyById()
            ->each(function (Performance $performance) use ($dryRun, &$deleted): void {
                $this->line(sprintf(
                    '  %s %s (%s)',
                    $dryRun ? 'Would delete' : 'Deleting',
                    $performance->displayName(),
                    $performance->startsAt()->format('d.m.Y H:i'),
                ));

                if (! $dryRun) {
                    $performance->delete();
                }

                $deleted++;
            });

        $this->info(sprintf(
            '%s %d draft performance(s) dated before %s.',
            $dryRun ? 'Would delete' : 'Deleted',
            $deleted,
            $cutoff->toIso8601String(),
        ));

        Log::info('Stale draft performance pruning run finished', [
            'dry_run' => $dryRun,
            'deleted' => $deleted,
            'older_than_days' => $days,
            'cutoff' => $cutoff->toIso8601String(),
        ]);

        return self::SUCCESS;
    }
}
