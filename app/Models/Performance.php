<?php

namespace App\Models;

use App\Concerns\HasClaudeReasoningLog;
use App\Concerns\LogsModelActivity;
use App\Concerns\ScopedByTeamAccess;
use App\Enums\CreatedBy;
use App\Enums\PerformanceStaffRole;
use App\Enums\PerformanceStatus;
use App\Listeners\NotifyPlanSubmitted;
use App\Listeners\NotifyRecordingAvailable;
use App\Services\PerformanceStaffSync;
use Carbon\CarbonInterface;
use Database\Factories\PerformanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * One dated performance of a {@see Format}. Everything the performances of a
 * format have in common — the name, the description — belongs to the format; a
 * performance holds only what can differ between them.
 *
 * Who plays it is one of those things. A format one troupe fills has its group on
 * the format, and its performances inherit it; an evening several groups share —
 * an Õppelava, a gala — is one format played once, with a performance per act,
 * each naming its own group and carrying the act's name off the board. {@see
 * performerName()} is the one place that distinction is resolved.
 *
 * `date` is the full moment the performance starts, stored in UTC like every
 * other timestamp here. The house does not think in UTC, though, so the hour is
 * only ever written and read through {@see venueTimezone()} — see
 * {@see startsAt()} and {@see momentFrom()}, which are the two ends of that
 * conversion and the only places it should happen.
 *
 * `location` is where it is played, free text as the board writes it. It is the
 * Planka card's to say and read-only here: every import rewrites it, so
 * anything typed over it would not survive the week. Empty means the card places the night nowhere, and every
 * listing shows a venue only when there is one rather than standing an absence
 * in.
 *
 * @property int $id
 * @property int $format_id
 * @property int|null $team_id
 * @property string|null $title
 * @property string|null $location
 * @property string|null $planka_card_id
 * @property Carbon|null $planka_imported_at
 * @property Carbon $date
 * @property int|null $duration
 * @property PerformanceStatus $status
 * @property CreatedBy $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Format $format
 * @property-read Team|null $team
 * @property-read Collection<int, TechnicalPlan> $technicalPlans
 * @property-read int|null $technical_plans_count
 * @property-read bool|null $has_sent_technical_plan
 * @property-read Collection<int, ClaudeReasoningLog> $reasoningLogs
 * @property-read Collection<int, User> $staff
 * @property-read Collection<int, PerformanceStaff> $staffings
 * @property-read Collection<int, User> $technicians
 * @property-read PerformanceRecording|null $recording
 */
#[Fillable([
    'format_id',
    'team_id',
    'title',
    'location',
    'planka_card_id',
    'planka_imported_at',
    'date',
    'duration',
    'status',
    'created_by',
])]
class Performance extends Model
{
    /** @use HasFactory<PerformanceFactory> */
    use HasClaudeReasoningLog, HasFactory, LogsModelActivity, ScopedByTeamAccess, SoftDeletes;

    /**
     * The permission — held by the "technician" role — that opens the performances
     * of every format in the house, not just those of the holder's own groups.
     */
    public const EDIT_ALL_PERMISSION = 'performances.edit_all';

    /**
     * The permission — held by the "technician" and "staff" roles — that shows
     * the house-wide overview of every performance, whatever format it belongs to
     * and whichever group plays it. Reading the bill is a right of its own: the
     * house's own people follow what is being played without being handed the
     * crew's power to change other groups' nights.
     */
    public const VIEW_ALL_PERMISSION = 'performances.view_all';

    /**
     * A performance nobody said anything about is one the house stands behind
     * and one somebody entered by hand: only the Planka import asks for a draft,
     * and only it comes from anywhere else. Spelt out here as well as in the
     * column defaults so a performance just created reads as both rather than as
     * attributes that have not come back from the database yet.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PerformanceStatus::Upcoming->value,
        'created_by' => CreatedBy::Manual->value,
    ];

    /**
     * Limit the query to the performances the given user may manage: those of the
     * formats their groups own. Holders of {@see EDIT_ALL_PERMISSION} are not
     * limited at all.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function editableBy(Builder $query, User $user): void
    {
        if (self::seesEverything($user)) {
            return;
        }

        $teamIds = $user->teamIds();

        // A performance is the group's through the format it belongs to, or by
        // being the group's own slot on an evening somebody else stages. The
        // second does not carry over to the format: a guest may correct their own
        // performance without touching the format it sits in.
        $query->where(fn (Builder $performance) => $performance
            ->whereHas('format', fn (Builder $format) => $format->whereIn('team_id', $teamIds))
            ->orWhereIn('performances.team_id', $teamIds));
    }

    /**
     * Limit the query to the performances the given user may read in the
     * house-wide overview. Holders of {@see VIEW_ALL_PERMISSION} — the crew and
     * the house's own people — are not limited at all; everybody else is shown
     * their own groups' nights.
     *
     * Mirrors {@see TechnicalPlan::listableBy()}: reading reaches at least as far
     * as writing, so what a user may edit they may always see listed.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function listableBy(Builder $query, User $user): void
    {
        if ($user->can(self::VIEW_ALL_PERMISSION)) {
            return;
        }

        $query->editableBy($user);
    }

    /**
     * Limit the query to the performances the given user may open on their own
     * details screen: every one they may edit — see {@see editableBy()} — plus
     * every one they are on the staff of, whatever the role and whether the
     * card or a person put them there. Somebody working a night sees what is
     * planned for it without being handed the right to change it.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function viewableBy(Builder $query, User $user): void
    {
        if (self::seesEverything($user)) {
            return;
        }

        $query->where(fn (Builder $performance) => $performance
            ->editableBy($user)
            ->orWhereHas('staffings', fn (Builder $staffing) => $staffing->where('user_id', $user->id)));
    }

    /**
     * Whether the user may open this performance's details screen — see
     * {@see viewableBy()}.
     */
    public function isViewableBy(User $user): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->viewableBy($user)
            ->exists();
    }

    /**
     * How far ahead the stand-in performance sits. Far enough that it is never
     * taken for a night anybody is playing, and never falls behind the picker's
     * "still to come" — see {@see placeholder()}.
     */
    private const PLACEHOLDER_YEARS_AHEAD = 5;

    /**
     * The one performance of the stand-in format, registered the first time it is
     * asked for: the night a plan is written under when the real one is not on
     * the books yet. Restored rather than duplicated if it has been put aside,
     * for the same reason as {@see Format::placeholder()}.
     */
    public static function placeholder(): self
    {
        $performance = static::withTrashed()->firstOrCreate(
            ['format_id' => Format::placeholder()->id],
            [
                'date' => self::momentFrom(
                    Carbon::today(self::venueTimezone())
                        ->addYears(self::PLACEHOLDER_YEARS_AHEAD)
                        ->toDateString(),
                ),
            ],
        );

        if ($performance->trashed()) {
            $performance->restore();
        }

        return $performance;
    }

    /**
     * Whether this is the stand-in performance — see {@see placeholder()}.
     */
    public function isPlaceholder(): bool
    {
        return $this->format->isPlaceholder();
    }

    /**
     * Leave the stand-in performance out: it is a filing drawer for the plans
     * whose night is not on the books, not an evening the house is playing, so
     * nothing counting or chasing performances should see it.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function excludingPlaceholder(Builder $query): void
    {
        $query->whereHas('format', fn (Builder $format) => $format
            ->where('formats.name', '!=', Format::PLACEHOLDER_NAME)
            ->orWhereNotNull('formats.team_id'));
    }

    /**
     * Limit the query to the performances played today, on the venue's clock —
     * not on the stored moments' UTC, which puts a late night on tomorrow's
     * bill. Both ends are worked out in {@see venueTimezone()} and only then
     * turned into the UTC the column holds.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function playedToday(Builder $query): void
    {
        $startOfDay = Carbon::today(self::venueTimezone());
        $endOfDay = $startOfDay->copy()->addDay();

        $query
            ->where('date', '>=', $startOfDay->utc())
            ->where('date', '<', $endOfDay->utc());
    }

    /**
     * Limit the query to the performances the house has vouched for. A draft is
     * one the Planka import registered and nobody has reviewed yet: its date may
     * be wrong or the night may not be happening at all, so it is kept out of
     * every listing a plan is written from until an admin clears it.
     *
     * An archived performance is left in: it has been played, not disowned, and
     * every caller that cares whether a night is still to come says so with a
     * date of its own rather than leaning on the status for it.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function vouchedFor(Builder $query): void
    {
        $query->whereIn('status', PerformanceStatus::vouchedFor());
    }

    /**
     * Limit the query to the performances whose night has passed and which are
     * still standing as upcoming — what the weekly archiving run works through.
     * A draft is not among them however old: nobody ever vouched for it, so
     * there is no night to have been played.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function playedButNotArchived(Builder $query, CarbonInterface $before): void
    {
        $query
            ->where('status', PerformanceStatus::Upcoming)
            ->where('date', '<', $before);
    }

    /**
     * Limit the query to the drafts whose night is already behind the given
     * moment — the ones nobody vouched for in time, which the daily pruning run
     * clears away. A night that has passed unreviewed was never going to be
     * one a plan is filed under.
     *
     * @param  Builder<Performance>  $query
     */
    #[Scope]
    protected function staleDraft(Builder $query, CarbonInterface $before): void
    {
        $query
            ->where('status', PerformanceStatus::Draft)
            ->where('date', '<', $before);
    }

    /**
     * Determine whether the user may manage the performances of the given format at
     * all — the question {@see editableBy()} asks, for a format that has none yet.
     */
    public static function manageableFor(User $user, Format $format): bool
    {
        if ($user->can(self::EDIT_ALL_PERMISSION)) {
            return true;
        }

        return $format->team_id !== null
            && $user->teams()->where('teams.id', $format->team_id)->exists();
    }

    /**
     * The groups a performance may be handed to: the ones the user belongs to,
     * or every group in the house for the holders of {@see EDIT_ALL_PERMISSION}.
     * Mirrors {@see Format::assignableTeams()}, on the performances' own right.
     *
     * @return Collection<int, Team>
     */
    public static function assignableTeams(User $user): Collection
    {
        $teams = $user->can(self::EDIT_ALL_PERMISSION)
            ? Team::query()
            : $user->teams();

        return $teams->orderByRaw('LOWER(teams.name)')->get();
    }

    /**
     * The format this is a performance of.
     *
     * @return BelongsTo<Format, $this>
     */
    public function format(): BelongsTo
    {
        return $this->belongsTo(Format::class);
    }

    /**
     * The group playing this performance, when it is not simply the format's own.
     * Set for the acts of an evening several groups share; empty otherwise.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Who is playing this performance: its own group, or the format's when it has
     * none of its own. Every screen, mail and listing asks the question here
     * rather than reaching for `format->team`, so an act on a shared evening is
     * never announced under the name of whoever happens to own the format.
     */
    public function performerName(): ?string
    {
        return $this->performedBy()?->name;
    }

    /**
     * How this night reads on a screen or in a mail: the format's name, with
     * the act's own title appended when it has one — e.g. a guest act's name on
     * an evening shared with others, where the format alone would leave three
     * identical names to choose between.
     */
    public function displayName(): string
    {
        return $this->title === null
            ? $this->format->name
            : $this->format->name.' — '.$this->title;
    }

    /**
     * Every act of the evening this performance belongs to, itself included,
     * in the order they were played: the format's performances on the same
     * day on the venue's clock. A night one group fills alone is just itself.
     *
     * @return Collection<int, Performance>
     */
    public function actsOfTheEvening(): Collection
    {
        $startOfDay = $this->startsAt()->copy()->startOfDay();
        $endOfDay = $startOfDay->copy()->addDay();

        return self::query()
            ->where('format_id', $this->format_id)
            ->where('date', '>=', $startOfDay->utc())
            ->where('date', '<', $endOfDay->utc())
            ->with(['format.team', 'team', 'onStage'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * The same group as an id — see {@see performerName()}.
     */
    public function performingTeamId(): ?int
    {
        return $this->team_id ?? $this->format->team_id;
    }

    /**
     * The group playing this performance as a model — its own, or the format's.
     * The one to chase about a missing plan, and the one whose members may read
     * the plans written for it.
     */
    public function performedBy(): ?Team
    {
        return $this->team ?? $this->format->team;
    }

    /**
     * Everybody a reminder about this night's missing technical plan may be
     * sent to: the members of the group playing it, and everybody the card
     * names on its staff — whatever their role, and whether or not they are
     * in that group. A guest performer is in no group of the house, and is
     * still somebody who owes the plan.
     *
     * One person on both lists is offered once.
     *
     * @return Collection<int, User>
     */
    public function reminderCandidates(): Collection
    {
        /** @var Collection<int, User> $members */
        $members = $this->performedBy()->members ?? new Collection;

        return $members->merge($this->staff);
    }

    /**
     * The technical plans prepared for this performance.
     *
     * @return HasMany<TechnicalPlan, $this>
     */
    public function technicalPlans(): HasMany
    {
        return $this->hasMany(TechnicalPlan::class);
    }

    /**
     * The video of this night, once somebody has said where it is. A night has
     * one or none — see {@see PerformanceRecording}, which also explains why a
     * link cleared leaves the row behind.
     *
     * @return HasOne<PerformanceRecording, $this>
     */
    public function recording(): HasOne
    {
        return $this->hasOne(PerformanceRecording::class);
    }

    /**
     * The people staffing this performance — on stage and behind it — whether
     * read off its Planka card ({@see PerformanceStaffSync}) or put on it by
     * hand. Everything that reads this treats the two alike; only the import
     * cares which is which.
     *
     * @return BelongsToMany<User, $this, PerformanceStaff, 'pivot'>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'performance_staff')
            ->using(PerformanceStaff::class)
            ->withPivot(['id', 'role', 'manually_added'])
            ->withTimestamps();
    }

    /**
     * The staffing rows themselves, rather than the people {@see staff()} reads
     * off them. Asked for when the *role* is the point and the person is
     * already known — one reader's own place on the bill, say: a person can
     * hold more than one job on a night, and each is a row of its own, so the
     * rows constrained to that person answer "what am I doing here" in one go.
     *
     * @return HasMany<PerformanceStaff, $this>
     */
    public function staffings(): HasMany
    {
        return $this->hasMany(PerformanceStaff::class);
    }

    /**
     * Whoever was in front of the audience this night, of everybody
     * {@see staff()} names: the players, and whoever compèred. Asked for on its
     * own because they are the people a recording of the evening is *of* — see
     * {@see NotifyRecordingAvailable}, which blind-copies them
     * when a video turns up.
     *
     * Everybody else the card names kept the night running from the side of it
     * and is left out: the desk, the camera, the door, the bar.
     *
     * @return BelongsToMany<User, $this, PerformanceStaff, 'pivot'>
     */
    public function onStage(): BelongsToMany
    {
        return $this->staff()
            ->wherePivotIn('role', [
                PerformanceStaffRole::Performer->value,
                PerformanceStaffRole::Host->value,
            ])
            // Every reader lists them in the same order, and the import gives
            // no order of its own worth keeping.
            ->orderBy('users.name');
    }

    /**
     * Whoever the card names as playing this night, of everybody
     * {@see staff()} names — the compère and the crew left out. Asked for on
     * its own because they are who a technical plan is written on behalf of —
     * see {@see NotifyPlanSubmitted}, which blind-copies them when a plan for
     * the night is first submitted.
     *
     * @return BelongsToMany<User, $this, PerformanceStaff, 'pivot'>
     */
    public function performers(): BelongsToMany
    {
        return $this->staff()
            ->wherePivot('role', PerformanceStaffRole::Performer->value)
            // Every reader lists them in the same order, and the import gives
            // no order of its own worth keeping.
            ->orderBy('users.name');
    }

    /**
     * Whoever is running sound and light this night, of everybody {@see staff()}
     * names. Asked for on its own because it is the one role the *performer*
     * needs a name for — the technical plan is written to somebody, and until
     * the card names them it is written to nobody in particular. Empty for a
     * night nobody has signed on to yet.
     *
     * @return BelongsToMany<User, $this, PerformanceStaff, 'pivot'>
     */
    public function technicians(): BelongsToMany
    {
        return $this->staff()
            ->wherePivot('role', PerformanceStaffRole::Technician->value)
            // Every reader lists them in the same order, and the import gives
            // no order of its own worth keeping.
            ->orderBy('users.name');
    }

    /**
     * This night's technicians by name, as every plan reader is shown them.
     *
     * @return array<int, string>
     */
    public function technicianNames(): array
    {
        return $this->technicians->pluck('name')->all();
    }

    /**
     * Whether smoke may be used at this night's venue — see
     * {@see locationAllowsSmoke()}.
     */
    public function allowsSmoke(): bool
    {
        return self::locationAllowsSmoke($this->location);
    }

    /**
     * Whether smoke may be used at the given venue. The halls that cannot take
     * it are named in `technical_plan.smoke_not_possible`, and as a location is
     * free text, each name is looked for anywhere inside it, ignoring case:
     * "improkeskus" catches "Tartu improkeskus" and "improkeskuse BB" too.
     *
     * A night with no location named is allowed it. An absent venue is an
     * unknown one, not the house's own room.
     *
     * `isSmokeAllowedAt()` in `resources/js/lib/technical-plan/plan.ts`
     * mirrors this for the wizard, which works on a plan not yet saved.
     */
    public static function locationAllowsSmoke(?string $location): bool
    {
        $venue = mb_strtolower(trim((string) $location));

        if ($venue === '') {
            return true;
        }

        foreach ((array) config('technical_plan.smoke_not_possible', []) as $name) {
            $name = mb_strtolower(trim((string) $name));

            if ($name !== '' && str_contains($venue, $name)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The wall clock the house runs on. Stored moments mean nothing to a
     * performer until they are read through this.
     */
    public static function venueTimezone(): string
    {
        return (string) config('performance.timezone', 'Europe/Tallinn');
    }

    /**
     * The moment this performance starts, on the venue's clock. This is the
     * form every screen and every mail shows; the stored UTC is an
     * implementation detail nothing outside the model should have to know.
     */
    public function startsAt(): CarbonInterface
    {
        return $this->date->setTimezone(self::venueTimezone());
    }

    /**
     * The curtain-up as the house says it: "19:00".
     */
    public function startTime(): string
    {
        return $this->startsAt()->format('H:i');
    }

    /**
     * The venue-local date the performance falls on: "2026-09-01". Not the same
     * as the stored date once a late night crosses midnight in UTC, which is
     * why this goes through {@see startsAt()} rather than reading `date`.
     */
    public function startDate(): string
    {
        return $this->startsAt()->toDateString();
    }

    /**
     * Turn a venue-local date and time — as a person typed them, or as the
     * Planka import read them off a card — into the UTC moment to store. A
     * missing time falls back to the venue's usual curtain-up rather than to
     * midnight, which would read as a real start time everywhere it was shown.
     */
    public static function momentFrom(string $date, ?string $startTime = null): CarbonInterface
    {
        $time = blank($startTime)
            ? (string) config('performance.default_start_time', '19:00')
            : $startTime;

        return Date::parse($date, self::venueTimezone())
            ->setTimeFromTimeString($time)
            ->utc();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'planka_imported_at' => 'datetime',
            'duration' => 'integer',
            'status' => PerformanceStatus::class,
            'created_by' => CreatedBy::class,
        ];
    }

    /**
     * Bootstrap the model and its traits.
     */
    protected static function booted(): void
    {
        // An act carrying no name of its own is one the format's name already
        // names, so an empty string is stored as an absence rather than as a
        // title nobody can see.
        static::saving(function (Performance $performance): void {
            if ($performance->title !== null && trim($performance->title) === '') {
                $performance->title = null;
            }
        });
    }

    /**
     * The properties worth an audit trail.
     *
     * @return array<int, string>
     */
    protected function activityLogAttributes(): array
    {
        return ['format_id', 'team_id', 'title', 'location', 'date', 'duration', 'status', 'created_by', 'planka_card_id'];
    }
}
