<?php

namespace App\Notifications\Teams;

use App\Models\TeamInvitation as TeamInvitationModel;
use App\Notifications\AboutRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeamInvitation extends Notification implements AboutRecord, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param  string  $loginUrl  a magic link that signs the invited address in
     *                            directly and lands on the dashboard, where the
     *                            pending invitation waits to be accepted or
     *                            declined — see App\Listeners\SendTeamInvitation
     */
    public function __construct(public TeamInvitationModel $invitation, public string $loginUrl)
    {
        //
    }

    /**
     * The team the recipient is invited to.
     */
    public function auditSubject(): ?Model
    {
        return $this->invitation->team;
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
        $team = $this->invitation->team;
        $inviter = $this->invitation->inviter;

        return (new MailMessage)
            ->subject(__('notifications.team_invitation.subject', ['team' => $team->name]))
            ->line(__('notifications.about_plaan'))
            ->line(__('notifications.team_invitation.invited', ['inviter' => $inviter->name, 'team' => $team->name]))
            ->line(__('notifications.team_invitation.respond'))
            ->action(__('notifications.log_in'), $this->loginUrl);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invitation_id' => $this->invitation->id,
            'team_id' => $this->invitation->team_id,
            'team_name' => $this->invitation->team->name,
            'role' => $this->invitation->role->value,
        ];
    }
}
