<?php

namespace App\Actions;

use App\Data\PlanContent;
use App\Enums\TechnicalPlanStatus;
use App\Events\TechnicalPlanStatusChanged;
use App\Exceptions\StalePlanRevision;
use App\Models\Performance;
use App\Models\TechnicalPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Write a plan — a first draft, a correction to one, or a submission — and put
 * its files in place.
 *
 * The caller is expected to have settled whether this user may write to the
 * plan at all; by the time it gets here that question is closed.
 *
 * Every save that changes what the plan says moves it on by one revision, so a
 * printed or shared copy can be told apart from the plan as it now stands. A
 * save made from an older revision than the stored one is refused unless the
 * editor has chosen to overwrite; see docs/adr/0004-guarding-against-unsaved-plan-copies.md.
 */
class SaveTechnicalPlan
{
    /**
     * @param  TechnicalPlan  $plan  An existing plan, or a new one carrying the token to save under.
     * @param  array<string, mixed>  $data  Validated wizard input.
     * @param  int|null  $baseRevision  The revision the editor's screen was showing. Null skips the check: a wizard loaded before revisions existed sends none.
     * @param  bool  $force  Whether the editor chose to overwrite a plan saved by somebody else since.
     *
     * @throws StalePlanRevision When the plan has moved past `$baseRevision` and the save is not forced.
     */
    public function handle(
        TechnicalPlan $plan,
        array $data,
        User $user,
        bool $submitting,
        ?int $baseRevision = null,
        bool $force = false,
    ): TechnicalPlan {
        return DB::transaction(fn (): TechnicalPlan => $this->write($plan, $data, $user, $submitting, $baseRevision, $force));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function write(
        TechnicalPlan $plan,
        array $data,
        User $user,
        bool $submitting,
        ?int $baseRevision,
        bool $force,
    ): TechnicalPlan {
        $wasNew = ! $plan->exists;
        $previousStatus = $wasNew ? null : $plan->status;

        // Read under a lock, so two saves landing together cannot both pass
        // the check against the same revision.
        $storedRevision = $wasNew
            ? null
            : (int) TechnicalPlan::query()->whereKey($plan->getKey())->lockForUpdate()->value('revision');

        if ($storedRevision !== null) {
            $plan->revision = $storedRevision;

            if (! $force && $baseRevision !== null && $baseRevision !== $storedRevision) {
                Log::info('Refused a save made from an outdated revision of a plan', [
                    'plan_id' => $plan->id,
                    'user_id' => $user->id,
                    'base_revision' => $baseRevision,
                    'stored_revision' => $storedRevision,
                ]);

                throw new StalePlanRevision($plan);
            }
        }

        $attributes = PlanContent::fromValidated($data, Performance::find((int) $data['meta']['performanceId'])) + [
            'performance_id' => $data['meta']['performanceId'],
        ];

        // A plan's owner is settled when it is created; a later save never
        // reassigns it, or holding the share link would be enough to take it.
        // Where the plan came from is settled the same way, from the copy the
        // wizard started it with: a later save does not rewrite its history.
        if ($wasNew) {
            $attributes['user_id'] = $user->id;
            $attributes['status'] = TechnicalPlanStatus::Draft;
            $plan->copied_from_plan_id = $this->copiedFromId($data['copiedFrom'] ?? null);
        }

        if ($submitting) {
            $attributes['status'] = TechnicalPlanStatus::Submitted;
            $attributes['submitted_at'] = now();
        }

        $plan->fill($attributes);

        $contentChanged = $plan->hasContentChanges();
        $filesBefore = $wasNew ? [] : $this->storedFiles($plan);

        // A technician approved this plan for one night. Anybody holding the
        // share link can re-point it from the wizard, so the approval must not
        // travel with it: the plan goes back to submitted, waiting for a
        // technician to look at it for the new night.
        $losesApproval = $previousStatus !== null
            && $plan->isDirty('performance_id')
            && ($plan->approved_at !== null || $previousStatus === TechnicalPlanStatus::Received);

        if ($losesApproval) {
            $plan->status = TechnicalPlanStatus::Submitted;
            $plan->approved_at = null;
        }

        $plan->save();

        if ($losesApproval && $previousStatus !== TechnicalPlanStatus::Submitted) {
            TechnicalPlanStatusChanged::dispatch($plan, $previousStatus, TechnicalPlanStatus::Submitted, $user);
        }

        $plan->syncAttachments($data['extra']['files'] ?? []);
        $plan->syncSceneSoundFiles();

        // Counted once the files are in place: swapping an attachment while
        // leaving the text alone is still a different plan from the one that
        // was printed.
        if ($contentChanged || (! $wasNew && $this->storedFiles($plan) !== $filesBefore)) {
            $plan->revision++;
            $plan->save();
        }

        Log::info($submitting ? 'Technical plan submitted' : 'Technical plan saved as a draft', [
            'plan_id' => $plan->id,
            'user_id' => $user->id,
            'performance_id' => $plan->performance_id,
            'status' => $plan->status->value,
            'revision' => $plan->revision,
            'created' => $wasNew,
            'forced' => $force,
            'scenes' => count($plan->scenes),
            'attachments' => count($data['extra']['files'] ?? []),
        ]);

        return $plan;
    }

    /**
     * The id of the plan a new plan was copied from, by the key the wizard sent.
     * A key that no longer matches a plan — deleted since it was copied — is
     * recorded as no source rather than refusing the save.
     */
    private function copiedFromId(mixed $token): ?int
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $id = TechnicalPlan::query()->where('token', $token)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The files stored on the plan right now, in every collection, as a sorted
     * list of their keys.
     *
     * @return list<string>
     */
    private function storedFiles(TechnicalPlan $plan): array
    {
        return array_values($plan->media()
            ->orderBy('uuid')
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->all());
    }
}
