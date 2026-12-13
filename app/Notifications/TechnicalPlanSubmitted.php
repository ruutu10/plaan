<?php

namespace App\Notifications;

use App\Http\Resources\PerformanceDetails;
use App\Http\Resources\PlanDocument;
use App\Http\Resources\TechnicalPlan as TechnicalPlanResource;
use App\Listeners\NotifyPlanSubmitted;
use App\Models\TechnicalPlan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The plan a performer has just submitted, mailed out in full — to the
 * performer as their own copy, and to the technical team as the plan they will
 * play the format from. Both get the same document; only the opening line and
 * the sharing link's framing differ.
 */
class TechnicalPlanSubmitted extends Notification implements AboutRecord, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param  array<int, string>  $blindCopies  The night's performers, who get
     *                                           a copy of the plan written on
     *                                           their behalf without being shown
     *                                           each other's addresses. Empty
     *                                           unless this is the author's own
     *                                           letter — see
     *                                           {@see NotifyPlanSubmitted}.
     */
    public function __construct(
        public TechnicalPlan $plan,
        public array $blindCopies = [],
    ) {
        //
    }

    /**
     * The plan mailed out.
     */
    public function auditSubject(): ?Model
    {
        return $this->plan;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $contactEmail = $this->plan->user?->email;

        $mail = (new MailMessage)
            ->subject(__('notifications.technical_plan_submitted.subject', ['plan' => $this->planLabel()]))
            ->view('emails.technical-plan-submitted', [
                // The document the wizard's review page and the printout show,
                // rendered by the same rules — see App\Http\Resources\PlanDocument.
                'doc' => PlanDocument::make(TechnicalPlanResource::make($this->plan)->resolve())
                    ->withContact($contactEmail)
                    ->resolve(),
                'details' => PerformanceDetails::make($this->plan->performance)->withFallbackName($this->plan->token)->resolve(),
                'publicUrl' => route('technical-plan.public', $this->plan),
                'contactEmail' => $contactEmail,
                'isAuthor' => $notifiable instanceof User && $notifiable->is($this->plan->user),
            ]);

        if ($this->blindCopies !== []) {
            $mail->bcc($this->blindCopies);
        }

        return $mail;
    }

    /**
     * How the plan is named in the subject line: the format it belongs to, or —
     * for a plan filled in ahead of any registered performance — its key.
     */
    private function planLabel(): string
    {
        $performance = $this->plan->performance;

        $parts = array_values(array_filter([
            $performance?->format->name,
            $performance?->startsAt()->format('d.m.Y'),
        ]));

        return $parts === [] ? $this->plan->token : implode(' · ', $parts);
    }
}
