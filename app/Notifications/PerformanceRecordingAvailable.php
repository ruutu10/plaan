<?php

namespace App\Notifications;

use App\Actions\BuildRecordingDownloadLink;
use App\Enums\RecordingDownloadLinkSource;
use App\Http\Resources\PerformanceDetails;
use App\Listeners\NotifyRecordingAvailable;
use App\Models\PerformanceRecording;
use App\Models\User;
use App\Services\JellyfinClient;
use App\Services\RecordingFileDetails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use MagicLink\MagicLink;

/**
 * The word to whoever wrote a night's technical plan, or was on stage that
 * night, that the video of it is up, with the topics the night touched on: its
 * plot tags, when it has them. The summary text itself stays out of the
 * letter. Who gets it, when, and that they only get it once, is
 * {@see NotifyRecordingAvailable}'s to settle.
 *
 * Every letter carries a download link of its own, made for its recipient: the
 * link needs no login, so whoever it is forwarded to may use it, and each
 * download through it is put down to the person it was sent to.
 */
class PerformanceRecordingAvailable extends Notification implements AboutRecord, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public PerformanceRecording $recording)
    {
        //
    }

    /**
     * The recording the letter announces.
     */
    public function auditSubject(): ?Model
    {
        return $this->recording;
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
        $performance = $this->recording->performance;
        $downloadLink = $this->downloadLink($notifiable);

        return (new MailMessage)
            ->subject(__('notifications.recording_available.subject', ['performance' => $this->label()]))
            ->view('emails.performance-recording-available', [
                'formatName' => $performance?->displayName(),
                'details' => PerformanceDetails::make($performance)->resolve(),
                // The item as the library holds it, so a link that was pasted
                // in an odd shape still opens the right episode. What was
                // typed is the fallback. Only the house can open the library,
                // so nobody else is shown the way in.
                'recordingUrl' => $notifiable instanceof User && $notifiable->isHouseStaff()
                    ? JellyfinClient::itemUrl($this->recording->item_id) ?? $this->recording->url
                    : null,
                'downloadUrl' => $downloadLink?->url,
                'downloadLinkExpiresOn' => $downloadLink === null
                    ? null
                    : BuildRecordingDownloadLink::expiresAt($downloadLink)?->format('d.m.Y'),
                // Read when the letter is sent rather than when it was queued;
                // a library that does not answer leaves it out.
                'recordingFile' => $downloadLink === null ? null : app(RecordingFileDetails::class)->for($this->recording),
                'plotTags' => $this->recording->plot_tags ?? [],
                // A summary typed in by the crew before the model got to it was
                // never the model's, and is not put down to it.
                'plotTagsAreGenerated' => $this->recording->plot_summary_generated_at !== null,
                'techEmail' => (string) config('technical_plan.tech_email'),
            ]);
    }

    /**
     * A download link made for this letter's recipient, when there is a video
     * to fetch and a library to fetch it from. Made when the letter is written
     * rather than when it was queued, so its days run from the day it arrives.
     */
    private function downloadLink(object $notifiable): ?MagicLink
    {
        $performance = $this->recording->performance;

        if (! $notifiable instanceof User
            || $performance === null
            || $this->recording->item_id === null
            || ! JellyfinClient::isConfigured()) {
            return null;
        }

        return app(BuildRecordingDownloadLink::class)->handle($performance, $notifiable, RecordingDownloadLinkSource::Email);
    }

    /**
     * How the night is named in the subject line: what was played and when.
     */
    private function label(): string
    {
        $performance = $this->recording->performance;

        $parts = array_values(array_filter([
            $performance?->format->name,
            $performance?->startsAt()->format('d.m.Y'),
        ]));

        return $parts === [] ? (string) $this->recording->id : implode(' · ', $parts);
    }
}
