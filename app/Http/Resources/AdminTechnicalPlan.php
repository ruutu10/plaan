<?php

namespace App\Http\Resources;

use App\Data\RecordLinks;
use App\Models\TechnicalPlan as TechnicalPlanModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the technical crew's overview of every plan in the house: what is
 * being staged, by whom, when, who handed the plan in and how far it has got.
 *
 * @property-read TechnicalPlanModel $resource
 */
class AdminTechnicalPlan extends JsonResource
{
    /** @var string|null */
    public static $wrap = null;

    /**
     * The screens this reader may open behind the row's names, once a caller
     * has said. Handed over afterwards rather than taken by the constructor,
     * which {@see JsonResource::collection()} calls with the row's index.
     */
    private ?RecordLinks $links = null;

    /**
     * Name where this row's format may be opened, for a caller that worked out
     * what the reader reaches.
     */
    public function linkedBy(RecordLinks $links): self
    {
        $this->links = $links;

        return $this;
    }

    /**
     * Transform the plan into a listable row.
     *
     * @return array{
     *     token: string,
     *     formatName: string|null,
     *     formatUrl: string|null,
     *     teamName: string|null,
     *     performanceId: int|null,
     *     performanceName: string|null,
     *     performanceTitle: string|null,
     *     performanceUrl: string|null,
     *     performanceLocation: string|null,
     *     performanceStartsAt: string|null,
     *     technicians: array<int, string>,
     *     submittedBy: string|null,
     *     submittedByEmail: string|null,
     *     status: string,
     *     statusLabel: string,
     *     revision: int,
     *     submittedAt: string|null,
     *     approvedAt: string|null,
     *     url: string,
     * }
     */
    public function toArray(Request $request): array
    {
        $plan = $this->resource;
        $format = $plan->performance?->format;

        return [
            'token' => $plan->token,
            'formatName' => $format?->name,
            // The format's own screen, when this reader may open it: the row
            // names what was staged as well as the plan written for it.
            'formatUrl' => ($this->links ?? RecordLinks::none())->formatUrl($plan->performance),
            'teamName' => $plan->performance?->performerName(),
            // The night itself, as something to name and as something to move
            // the plan away from: the details page offers the crew a different
            // one to file it under.
            'performanceId' => $plan->performance?->getKey(),
            'performanceName' => $plan->performance?->displayName(),
            // The act's own name for the night, apart from the format's, and
            // the night's screen it opens when this reader may reach it.
            'performanceTitle' => $plan->performance?->title,
            'performanceUrl' => ($this->links ?? RecordLinks::none())->performanceUrl($plan->performance),
            'performanceLocation' => $plan->performance?->location,
            'performanceStartsAt' => $plan->performance?->date->toIso8601String(),
            // Who is at the desk that night, when the import has read it off
            // the night's card. Empty until somebody has signed on.
            'technicians' => $plan->performance?->technicianNames() ?? [],
            'submittedBy' => $plan->user?->name,
            'submittedByEmail' => $plan->user?->email,
            'status' => $plan->status->value,
            'statusLabel' => $plan->status->label(),
            'revision' => $plan->revision,
            'submittedAt' => $plan->submitted_at?->toIso8601String(),
            // Stays set once the plan is archived, so a screen can still say
            // whether a technician ever approved it.
            'approvedAt' => $plan->approved_at?->toIso8601String(),
            'url' => route('technical-plan.public', $plan),
        ];
    }
}
