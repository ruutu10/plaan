<?php

namespace App\Http\Resources;

use App\Enums\TechnicalPlanStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The plan as a *finished document*: every value already rendered to the string
 * the reader sees. The wizard's review page, the printout and the mail all show
 * the same document, so the rules that turn stored values into readable
 * ones — the em dash for a blank field, "Jah — detail", the smoke wording, file
 * sizes — live here rather than in each template.
 *
 * The wizard cannot use this directly: its review step renders a plan that has
 * not been saved yet, so the same rules are mirrored in
 * `resources/js/lib/technical-plan/presentPlan.ts`. The two are held
 * together by `tests/fixtures/plan-document.json`, which both are asserted
 * against — a rule changed on one side alone fails a test.
 *
 * Input is the array shape produced by {@see TechnicalPlan}, which is also the
 * frontend's `Plan` shape, so both presenters read the very same input.
 *
 * @property-read array<string, mixed> $resource
 */
class PlanDocument extends JsonResource
{
    /** @var string|null */
    public static $wrap = null;

    /**
     * Who to name as the plan's contact: the person who handed the plan in.
     * Not rendered from the plan's own values, so it is handed in separately —
     * the mail reads it off the plan's author, and the wizard off the
     * `authorEmail` {@see TechnicalPlan} reports, falling back to the signed-in
     * user for a plan that has no author yet.
     */
    private string $contact = '';

    public function withContact(?string $email): static
    {
        $this->contact = (string) $email;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $plan = $this->resource;
        $meta = $plan['meta'];
        $sound = $plan['sound'];
        $equipment = $plan['equipment'];

        return [
            'token' => $plan['token'] ?? null,
            'statusLabel' => self::statusLabel($plan['status'] ?? null),
            'revisionLabel' => self::revisionLabel($plan['revision'] ?? null),

            'formatName' => self::dash($meta['formatName'] ?? null),
            'performer' => self::dash($meta['performer'] ?? null),
            'contact' => self::dash($this->contact),
            'performanceDate' => self::dash($meta['performanceDate'] ?? null),
            'startTime' => self::dash($meta['startTime'] ?? null),
            'location' => self::dash($meta['location'] ?? null),
            'durationLabel' => self::duration($meta['duration'] ?? null),
            'description' => self::dash($meta['description'] ?? null),
            'techniciansLine' => self::techniciansLine($meta['technicians'] ?? null),

            'micsSummary' => self::answer($sound['micsMode'] ?? null, $sound['micsDetail'] ?? null),
            'musicianSummary' => self::answer($sound['musicianMode'] ?? null, $sound['musicianDetail'] ?? null),

            'scenes' => self::scenes($plan['scenes'] ?? [], $meta['duration'] ?? null),

            'equipmentItems' => self::equipmentItems($equipment['items'] ?? []),
            'smokeSummary' => self::smoke($equipment['smoke'] ?? null),
            'suggestionsLine' => self::suggestions($equipment['suggestions'] ?? null, $equipment['suggestNote'] ?? null),

            'notes' => self::dash($plan['extra']['notes'] ?? null),
            'files' => self::files($plan['extra']['files'] ?? []),
        ];
    }

    /**
     * A value the plan may have left empty, shown as an em dash.
     */
    public static function dash(mixed $value): string
    {
        $text = trim((string) $value);

        return $text !== '' ? $text : '—';
    }

    /**
     * Who is running the night, on one line. An em dash would read as a field
     * the plan forgot to ask; a night nobody has signed on to yet is not that,
     * so it is said in words instead — the answer is still to come.
     */
    public static function techniciansLine(mixed $names): string
    {
        $named = self::names($names);

        return $named === [] ? self::noTechnician() : implode(', ', $named);
    }

    /**
     * A list of people, tidied to the ones actually named.
     *
     * @return array<int, string>
     */
    private static function names(mixed $names): array
    {
        $rows = [];

        foreach (is_array($names) ? $names : [] as $name) {
            $text = is_scalar($name) ? trim((string) $name) : '';

            if ($text !== '') {
                $rows[] = $text;
            }
        }

        return $rows;
    }

    /**
     * A "yes/no" answer and its free-text detail, on one line. Used for the two
     * sound questions and for the technician's offer of suggestions.
     */
    public static function answer(mixed $mode, mixed $detail): string
    {
        if ($mode !== 'yes') {
            return __('plans.document.no');
        }

        $text = trim((string) $detail);

        return $text !== ''
            ? __('plans.document.yes_with', ['text' => $text])
            : __('plans.document.yes');
    }

    /**
     * What the plan says about a night nobody has signed on to run yet. The
     * performer is told the answer is still coming rather than left to read an
     * absence — mirrored by `NO_TECHNICIAN` in the wizard's own `presentPlan.ts`.
     */
    public static function noTechnician(): string
    {
        return __('plans.document.no_technician');
    }

    /**
     * Whether the performer wants the technician's suggestions, and what they
     * wrote alongside. Unlike {@see answer()} the note is kept even on a "no":
     * someone declining suggestions and then explaining why is telling the
     * technician something worth reading.
     */
    public static function suggestions(mixed $mode, mixed $note): string
    {
        $text = trim((string) $note);

        return __($mode === 'yes' ? 'plans.document.yes' : 'plans.document.no')
            .($text !== '' ? ' — '.$text : '');
    }

    public static function duration(mixed $minutes): string
    {
        return $minutes ? __('plans.document.minutes', ['minutes' => $minutes]) : '—';
    }

    public static function smoke(mixed $smoke): string
    {
        return match ($smoke) {
            'no' => __('plans.document.smoke_no'),
            'yes' => __('plans.document.yes'),
            default => __('plans.document.smoke_minimal'),
        };
    }

    /**
     * The plan's status in the reader's words. Unknown values fall back to the
     * draft label, which is what an unsaved plan in the wizard is.
     */
    public static function statusLabel(mixed $status): string
    {
        return (TechnicalPlanStatus::tryFrom((string) $status) ?? TechnicalPlanStatus::Draft)->label();
    }

    /**
     * Which save of the plan the document shows, so a printed copy can be held
     * up against the plan as it stands. A plan that has never been saved has
     * no revision yet, and says so.
     */
    public static function revisionLabel(mixed $revision): string
    {
        return is_numeric($revision)
            ? __('plans.document.revision', ['revision' => (int) $revision])
            : __('plans.document.unsaved');
    }

    /**
     * A file size both the mail and the browser render identically. Laravel's
     * `Number::fileSize()` formats through the app locale, which would put a
     * comma in the mail and a full stop on screen for the same file.
     */
    public static function fileSize(mixed $bytes): string
    {
        $bytes = (int) $bytes;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $size = $bytes / 1024;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return number_format($size, 1, '.', '').' '.$units[$unit];
    }

    /**
     * The scene rows, numbered as the reader counts them: a cue called out as
     * "stseen 4" is the fourth row in the mail, on the printout and in the
     * technician's playback view alike.
     *
     * @param  array<int, array<string, mixed>>  $scenes
     * @return array<int, array<string, mixed>>
     */
    private static function scenes(array $scenes, mixed $totalMinutes): array
    {
        $num = 0;
        $rows = [];

        // The evening's shape: which scene opens each part of the show, and how
        // long that part runs. Empty for a show not played in parts.
        $parts = [];

        foreach (TechnicalPlan::showParts($scenes, is_numeric($totalMinutes) ? (int) $totalMinutes : null) as $part) {
            $parts[$part['start']] = TechnicalPlan::actLabel($part['num'], $part['minutes']);
        }

        foreach (array_values($scenes) as $index => $scene) {
            $intermission = TechnicalPlan::intermission($scene['intermission'] ?? null);

            // The interval is a break in the running order rather than a scene:
            // it is one line across the table, so the whole of it is said in the
            // name, and the scene numbering steps over it.
            if ($intermission > 0) {
                $rows[] = [
                    'num' => 0,
                    'name' => TechnicalPlan::intermissionLabel($intermission),
                    'light' => '',
                    'sounds' => [],
                    'soundText' => '',
                    'notes' => '',
                    'intermission' => $intermission,
                    'actLabel' => '',
                ];

                continue;
            }

            $sounds = self::sounds($scene['sounds'] ?? null);
            $num++;

            $rows[] = [
                'num' => $num,
                'name' => self::dash($scene['name'] ?? null),
                'light' => self::dash($scene['light'] ?? null),
                'sounds' => $sounds,
                // The cues get their own lines above this, so the text is only
                // stood in for by a dash when the scene has no sound at all.
                'soundText' => self::soundText($scene, $sounds),
                'notes' => self::dash($scene['notes'] ?? null),
                'intermission' => 0,
                'actLabel' => $parts[$index] ?? '',
            ];
        }

        return $rows;
    }

    /**
     * A scene's cues, in the order they are played. Each is a file or a link,
     * never both, so the template can render a row from whichever it finds.
     * Entries holding neither were never a cue and are dropped.
     *
     * @param  array<int, mixed>|null  $sounds
     * @return array<int, array<string, mixed>>
     */
    private static function sounds(?array $sounds): array
    {
        $rows = [];

        foreach ($sounds ?? [] as $sound) {
            if (! is_array($sound)) {
                continue;
            }

            $file = is_array($sound['file'] ?? null) ? self::file($sound['file']) : null;
            $url = trim((string) ($sound['url'] ?? ''));

            if ($file === null && $url === '') {
                continue;
            }

            $rows[] = ['file' => $file, 'url' => $url];
        }

        return $rows;
    }

    /**
     * The scene's own words about its sound. Handed the cues the caller has
     * already worked out rather than counting them again.
     *
     * @param  array<string, mixed>  $scene
     * @param  array<int, array<string, mixed>>  $sounds
     */
    private static function soundText(array $scene, array $sounds): string
    {
        $text = trim((string) ($scene['sound'] ?? ''));

        if ($text !== '') {
            return $text;
        }

        return $sounds !== [] ? '' : '—';
    }

    /**
     * One file handle, named and sized. The same shape for a scene's sound cue
     * and for a plan attachment, so a template renders either the same way.
     *
     * @param  array<string, mixed>  $file
     * @return array<string, mixed>
     */
    private static function file(array $file): array
    {
        return [
            'name' => (string) ($file['name'] ?? ''),
            'sizeLabel' => self::fileSize($file['size'] ?? 0),
            'url' => $file['url'] ?? null,
            'downloadUrl' => $file['downloadUrl'] ?? null,
        ];
    }

    /**
     * Rows the performer left entirely blank are not part of the document.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, string>>
     */
    private static function equipmentItems(array $items): array
    {
        $filled = array_filter(
            $items,
            fn (array $item): bool => trim((string) ($item['name'] ?? '')) !== ''
                || trim((string) ($item['use'] ?? '')) !== '',
        );

        return array_values(array_map(fn (array $item): array => [
            'name' => self::dash($item['name'] ?? null),
            'use' => self::dash($item['use'] ?? null),
        ], $filled));
    }

    /**
     * @param  array<int, array<string, mixed>>  $files
     * @return array<int, array<string, mixed>>
     */
    private static function files(array $files): array
    {
        return array_values(array_map(self::file(...), $files));
    }
}
