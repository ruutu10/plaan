<?php

namespace App\Notifications;

use App\Http\Resources\PerformanceDetails;
use App\Models\Performance;
use App\Models\TechnicalPlan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The word back to a plan's own author that the technical team has picked it
 * up — sent the moment a plan moves from submitted to received, so the
 * performer knows their plan reached someone rather than sitting unread. The
 * technical team is copied on their own letter, so the mail also stands as
 * the crew's own record of who was told.
 */
class TechnicalPlanReceived extends Notification implements AboutRecord, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public TechnicalPlan $plan, public User $confirmedBy)
    {
        //
    }

    /**
     * The plan confirmed as received.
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
        $performance = $this->plan->performance;
        $techEmail = (string) config('technical_plan.tech_email');
        $recipientEmail = $notifiable instanceof User ? $notifiable->email : null;

        $mail = (new MailMessage)
            ->subject(__('notifications.technical_plan_received.subject', ['plan' => $this->planLabel()]))
            ->view('emails.technical-plan-received', [
                'formatName' => $this->formatName($performance),
                'details' => PerformanceDetails::make($performance)->withFallbackName($this->plan->token)->resolve(),
                'statusLabel' => $this->plan->status->label(),
                'confirmedByName' => $this->confirmedBy->name,
                'publicUrl' => route('technical-plan.public', $this->plan),
                'techEmail' => $techEmail,
            ]);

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

    /**
     * How the night is named in the letter — see
     * {@see Performance::displayName()} — or the plan's own key for a plan
     * whose performance has since been put aside.
     */
    private function formatName(?Performance $performance): string
    {
        return $performance?->displayName() ?? $this->plan->token;
    }
}
