<?php

namespace App\Exceptions;

use App\Models\TechnicalPlan;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A save written over a plan that somebody else has saved since the editor
 * opened it. The editor's screen shows content the server no longer holds, so
 * the save is refused rather than silently undoing the other person's work;
 * the wizard then offers to reload the plan or to overwrite it on purpose.
 *
 * See docs/adr/0004-guarding-against-unsaved-plan-copies.md.
 */
class StalePlanRevision extends RuntimeException
{
    public function __construct(public readonly TechnicalPlan $plan)
    {
        parent::__construct("Plaani on vahepeal muudetud — nüüd versioon {$plan->revision}.");
    }

    /**
     * Answer the wizard with the revision the plan has moved on to.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'revision' => $this->plan->revision,
            'stale' => true,
        ], 409);
    }
}
