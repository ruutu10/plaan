<?php

namespace App\Http\Requests\Performances;

use App\Enums\PerformanceStatus;
use App\Models\Performance;
use App\Rules\JellyfinItemUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SavePerformanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request. The same rules
     * cover adding a performance and correcting one, so which right is asked for
     * turns on whether the route names a performance at all.
     */
    public function authorize(): bool
    {
        $performance = $this->route('performance');

        return $performance instanceof Performance
            ? Gate::allows('update', $performance)
            : Gate::allows('create', [Performance::class, $this->route('format')]);
    }

    /**
     * A cleared field arrives as an empty string from a plain HTML client. None
     * of these is a bad value: a performance nobody has timed, one nobody has
     * given an hour, an act the format's own name already names, a slot played by
     * the format's own group. All are handled further down as an absence.
     */
    protected function prepareForValidation(): void
    {
        foreach (['duration', 'start_time', 'title', 'team_id', 'planka_card_id', 'recording_url', 'recording_plot_summary'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The format is not among them: a performance belongs to the format in the URL and
     * is never moved to another by saving it.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The act's own name, for an evening several groups share. Left
            // out, the format's name is what the performance is listed under.
            'title' => ['nullable', 'string', 'max:255'],
            // `location` is deliberately absent: the venue belongs to the
            // Planka card and is rewritten from it on every run, so nothing
            // typed here would outlive the next import — see
            // ImportPlankaPerformances::syncLocation().
            // The group playing this performance, when it is not the format's
            // own. Held to the groups the user may hand a performance to, the
            // way a format's owner is held by SaveFormatRequest.
            'team_id' => [
                'nullable',
                'integer',
                Rule::in(Performance::assignableTeams($this->user())->modelKeys()),
            ],
            // The card on the Planka board this performance was announced on.
            // Filled by the import; typed in by hand for one that was not.
            'planka_card_id' => ['nullable', 'string', 'max:255'],
            // Where the video of this night lives. The crew's to say — see
            // PerformancePolicy::linkRecording() — and refused outright from
            // anybody else, so a form that should not be offering the field at
            // all is answered rather than quietly obeyed.
            'recording_url' => [
                'nullable',
                Rule::prohibitedIf(fn (): bool => ! $this->maySetRecordingLink()),
                'string',
                'max:2048',
                new JellyfinItemUrl,
            ],
            // What happened on stage, as read off the recording's subtitles —
            // the crew's to correct, by the same right as the link itself.
            'recording_plot_summary' => [
                'nullable',
                Rule::prohibitedIf(fn (): bool => ! $this->maySetRecordingLink()),
                'string',
                'max:10000',
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            // Curtain-up on the venue's clock, as a 24-hour "19:00". Left out,
            // the performance takes the house's usual hour — see
            // Performance::momentFrom().
            'start_time' => ['nullable', 'date_format:H:i'],
            // Minutes. A performance may be timed loosely or not at all, but a full
            // day of it is a typo rather than a plan.
            'duration' => ['nullable', 'integer', 'min:1', 'max:1440'],
            // Where the performance stands: waiting to be reviewed, on the
            // bill, or played. Sent only by the screens that offer the picker;
            // left out, the performance keeps the standing it had — a new one
            // is vouched for by the adding.
            'status' => ['sometimes', 'string', Rule::in(PerformanceStatus::values())],
        ];
    }

    /**
     * The validated input as the model takes it: the date and the start time
     * are two fields on the form but one stored moment, so they are folded
     * together here rather than in each controller action.
     *
     * `status` is left exactly as it arrived — present or absent — so a save
     * that says nothing about it goes on saying nothing.
     *
     * @return array<string, mixed>
     */
    public function performanceAttributes(): array
    {
        $data = $this->validated();

        $data['date'] = Performance::momentFrom($data['date'], $data['start_time'] ?? null);

        unset($data['start_time']);

        // The recording is a record of its own, not a column here — see
        // App\Models\PerformanceRecording and recordingUrl() below.
        unset($data['recording_url'], $data['recording_plot_summary']);

        return $data;
    }

    /**
     * Whether this request both may and does say anything about the
     * recording's plot summary — asked first for the same reason as
     * {@see saysAnythingAboutRecording()}.
     */
    public function saysAnythingAboutPlotSummary(): bool
    {
        return $this->maySetRecordingLink() && $this->has('recording_plot_summary');
    }

    /**
     * The corrected plot summary, or null for one being cleared.
     */
    public function plotSummary(): ?string
    {
        $summary = $this->input('recording_plot_summary');

        return is_string($summary) && trim($summary) !== '' ? trim($summary) : null;
    }

    /**
     * Whether this request both may and does say anything about the night's
     * recording.
     *
     * Asked before the link is touched at all, because `prohibited` passes a
     * value that is empty: a form that has no business offering the field, and
     * so posts it blank, would otherwise clear a link the crew put there.
     */
    public function saysAnythingAboutRecording(): bool
    {
        return $this->maySetRecordingLink() && $this->has('recording_url');
    }

    /**
     * The address of the night's recording, or null for a link being cleared.
     * Empty strings are already an absence by here — see
     * {@see prepareForValidation()}.
     */
    public function recordingUrl(): ?string
    {
        $url = $this->input('recording_url');

        return is_string($url) ? $url : null;
    }

    /**
     * Whether this reader may say where the recording is.
     *
     * False when the route names no performance: a link to the video of a night
     * that has not happened is not a thing, and the field is not offered when
     * one is being added.
     */
    private function maySetRecordingLink(): bool
    {
        $performance = $this->route('performance');

        return $performance instanceof Performance
            && Gate::allows('linkRecording', $performance);
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => __('performances.validation.date_required'),
            'date.date_format' => __('performances.validation.date_format'),
            'start_time.date_format' => __('performances.validation.start_time_format'),
            'duration.max' => __('performances.validation.duration_max'),
            'title.max' => __('performances.validation.title_max'),
            'team_id.in' => __('performances.validation.team_not_yours'),
            'status.in' => __('performances.validation.status'),
            'recording_url.prohibited' => __('performances.validation.recording_url_technician_only'),
            'recording_url.max' => __('performances.validation.recording_url_max'),
            'recording_plot_summary.prohibited' => __('performances.validation.plot_summary_technician_only'),
            'recording_plot_summary.max' => __('performances.validation.plot_summary_max'),
        ];
    }
}
