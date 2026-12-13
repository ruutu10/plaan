<?php

namespace App\Notifications\Teams;

use App\Models\Team;
use App\Models\User;
use App\Notifications\AboutRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AddedToTeam extends Notification implements AboutRecord, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Team $team, public string $loginUrl, public User $addedBy)
    {
        //
    }

    /**
     * The team the recipient was added to.
     */
    public function auditSubject(): ?Model
    {
        return $this->team;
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
        return (new MailMessage)
            ->subject(__('notifications.added_to_team.subject', ['team' => $this->team->name]))
            ->line(__('notifications.about_plaan'))
            ->line(__('notifications.added_to_team.added', [
                'adder' => $this->addedBy->name,
                'team' => $this->team->name,
            ]))
            ->line(__('notifications.added_to_team.log_in'))
            ->action(__('notifications.log_in'), $this->loginUrl);
    }
}
