<?php

namespace Tests\Feature;

use App\Enums\PerformanceStaffRole;
use App\Enums\TechnicalPlanStatus;
use App\Events\TechnicalPlanPerformanceChanged;
use App\Events\TechnicalPlanStatusChanged;
use App\Models\Format;
use App\Models\Performance;
use App\Models\PerformanceRecording;
use App\Models\Team;
use App\Models\TechnicalPlan;
use App\Models\User;
use App\Notifications\TechnicalPlanReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TechnicalPlanAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('technical-plans.index'))
            ->assertRedirect(route('login'));
    }

    public function test_users_without_the_technician_role_may_open_the_overview(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('technical-plans/Index')
                ->has('plans', 0));
    }

    public function test_the_overview_shows_a_plain_user_their_own_plan(): void
    {
        $user = User::factory()->create();

        // Filed under somebody else's night: it is theirs by having written it.
        $own = TechnicalPlan::factory()->submitted()->create([
            'user_id' => $user->id,
            'performance_id' => Performance::factory()->create(['date' => '2026-03-01']),
        ]);

        TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()->create(['date' => '2026-04-01']),
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 1)
                ->where('plans.0.token', $own->token));
    }

    public function test_the_overview_shows_a_plain_user_the_plans_of_their_teams_formats(): void
    {
        $user = User::factory()->create();
        $team = $this->teamOf($user, 'Märold');
        $format = Format::factory()->create(['team_id' => $team->id]);

        $ours = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()->create([
                'format_id' => $format->id,
                'date' => '2026-05-01',
            ]),
        ]);

        // Another group's evening entirely.
        TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()->create(['date' => '2026-06-01']),
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 1)
                ->where('plans.0.token', $ours->token));
    }

    public function test_the_overview_shows_a_plain_user_their_teams_own_slot_on_someone_elses_evening(): void
    {
        $user = User::factory()->create();
        $team = $this->teamOf($user, 'Märold');

        // An Õppelava slot: the format belongs to the house, the act to the team.
        $ours = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()->create([
                'team_id' => $team->id,
                'date' => '2026-05-01',
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 1)
                ->where('plans.0.token', $ours->token));
    }

    public function test_the_overview_shows_a_plain_user_their_teams_unfinished_drafts(): void
    {
        $user = User::factory()->create();
        $team = $this->teamOf($user, 'Märold');
        $format = Format::factory()->create(['team_id' => $team->id]);

        // Written by a team-mate and never handed in: the group still owes it,
        // so the overview is exactly where they would go looking for it.
        $draft = TechnicalPlan::factory()->create([
            'status' => TechnicalPlanStatus::Draft,
            'user_id' => User::factory()->create()->id,
            'performance_id' => Performance::factory()->create([
                'format_id' => $format->id,
                'date' => '2026-05-01',
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 1)
                ->where('plans.0.token', $draft->token));
    }

    public function test_the_overview_hides_another_teams_plans_from_a_plain_user(): void
    {
        $user = User::factory()->create();
        $this->teamOf($user, 'Märold');

        $theirTeam = Team::factory()->create(['name' => 'Improteater']);
        $theirFormat = Format::factory()->create(['team_id' => $theirTeam->id]);

        TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()->create([
                'format_id' => $theirFormat->id,
                'date' => '2026-05-01',
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('plans', 0));
    }

    public function test_technicians_can_open_the_overview(): void
    {
        $this->actingAs($this->technician())
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('technical-plans/Index')
                ->has('plans', 0));
    }

    public function test_the_overview_lists_every_plan_whatever_its_status(): void
    {
        $author = User::factory()->create(['name' => 'Mart Naide', 'email' => 'mart@naide.ee']);
        $team = Team::factory()->create(['name' => 'Märold']);
        $format = Format::factory()->create(['team_id' => $team->id, 'name' => 'Festival 2026']);
        $performance = Performance::factory()->create(['format_id' => $format->id, 'date' => '2026-08-01']);

        $submitted = TechnicalPlan::factory()->submitted()->create([
            'user_id' => $author->id,
            'performance_id' => $performance->id,
        ]);

        // A draft by somebody else, for a performance of another team: the crew
        // sees the whole house, not one team's corner of it. Both are staged
        // before the plan asserted on below, which sorts them after it.
        $draft = TechnicalPlan::factory()->create([
            'status' => TechnicalPlanStatus::Draft,
            'performance_id' => Performance::factory()->create(['date' => '2026-10-01']),
        ]);

        $archived = TechnicalPlan::factory()->create([
            'status' => TechnicalPlanStatus::Archived,
            'performance_id' => Performance::factory()->create(['date' => '2026-11-01']),
        ]);

        $this->actingAs($this->technician())
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('technical-plans/Index')
                ->has('plans', 3)
                ->where('plans.0.token', $submitted->token)
                ->where('plans.0.formatName', 'Festival 2026')
                ->where('plans.0.teamName', 'Märold')
                ->where('plans.0.performanceStartsAt', fn ($value) => Carbon::parse($value)
                    ->setTimezone(Performance::venueTimezone())
                    ->toDateString() === '2026-08-01')
                ->where('plans.0.submittedBy', 'Mart Naide')
                ->where('plans.0.submittedByEmail', 'mart@naide.ee')
                ->where('plans.0.status', TechnicalPlanStatus::Submitted->value)
                ->where('plans.0.statusLabel', TechnicalPlanStatus::Submitted->label())
                ->where('plans.0.url', route('technical-plan.public', $submitted))
                ->where('plans', fn ($plans) => collect($plans)
                    ->pluck('token')
                    ->contains($draft->token))
                ->where('plans', fn ($plans) => collect($plans)
                    ->pluck('token')
                    ->contains($archived->token)));
    }

    public function test_the_overview_sorts_the_earliest_performance_first(): void
    {
        $newer = TechnicalPlan::factory()->create([
            'performance_id' => Performance::factory()->create(['date' => '2026-09-10']),
        ]);
        $older = TechnicalPlan::factory()->create([
            'performance_id' => Performance::factory()->create(['date' => '2026-01-10']),
        ]);

        $this->actingAs($this->technician())
            ->get(route('technical-plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('plans.0.token', $older->token)
                ->where('plans.1.token', $newer->token));
    }

    public function test_the_view_all_ability_is_shared_with_the_frontend(): void
    {
        $this->actingAs($this->technician())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.viewAllTechnicalPlans', true));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.viewAllTechnicalPlans', false));
    }

    public function test_the_edit_all_ability_is_shared_with_the_frontend(): void
    {
        $this->actingAs($this->technician())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.editAllTechnicalPlans', true));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.editAllTechnicalPlans', false));
    }

    public function test_guests_cannot_open_a_plans_details(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->get(route('technical-plans.show', $plan))
            ->assertRedirect(route('login'));
    }

    public function test_a_plain_user_cannot_open_the_details_of_a_plan_that_is_not_theirs(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('technical-plans.show', $plan))
            ->assertForbidden();
    }

    public function test_a_plain_user_can_open_the_details_of_their_own_plan(): void
    {
        $user = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('technical-plans/Show')
                ->where('plan.token', $plan->token));
    }

    public function test_a_plain_user_can_open_the_details_of_their_teams_plan(): void
    {
        $user = User::factory()->create();
        $team = $this->teamOf($user, 'Märold');
        $format = Format::factory()->create(['team_id' => $team->id]);

        // A team-mate's plan, not their own: every row the overview offers has
        // to open, or the listing sends people at a door that shuts.
        $plan = TechnicalPlan::factory()->submitted()->create([
            'user_id' => User::factory()->create()->id,
            'performance_id' => Performance::factory()->create(['format_id' => $format->id]),
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('technical-plans/Show')
                ->where('plan.token', $plan->token));
    }

    public function test_technicians_can_open_a_plans_details(): void
    {
        $author = User::factory()->create(['name' => 'Mart Naide', 'email' => 'mart@naide.ee']);
        $team = Team::factory()->create(['name' => 'Märold']);
        $format = Format::factory()->create(['team_id' => $team->id, 'name' => 'Festival 2026']);
        $performance = Performance::factory()
            ->playedAt('Vaba Lava, Telliskivi')
            ->create(['format_id' => $format->id, 'date' => '2026-08-01']);

        $plan = TechnicalPlan::factory()->submitted()->create([
            'user_id' => $author->id,
            'performance_id' => $performance->id,
            'submitted_at' => '2026-07-20 12:00:00',
        ]);

        $this->actingAs($this->technician())
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('technical-plans/Show')
                ->where('plan.token', $plan->token)
                ->where('plan.formatName', 'Festival 2026')
                ->where('plan.teamName', 'Märold')
                ->where('plan.performanceLocation', 'Vaba Lava, Telliskivi')
                ->where('plan.performanceStartsAt', fn ($value) => Carbon::parse($value)
                    ->setTimezone(Performance::venueTimezone())
                    ->toDateString() === '2026-08-01')
                ->where('plan.submittedBy', 'Mart Naide')
                ->where('plan.submittedByEmail', 'mart@naide.ee')
                ->where('plan.status', TechnicalPlanStatus::Submitted->value)
                ->where('plan.statusLabel', TechnicalPlanStatus::Submitted->label())
                ->where('plan.submittedAt', '2026-07-20T12:00:00+00:00')
                ->where('plan.approvedAt', null)
                ->where('plan.url', route('technical-plan.public', $plan))
                ->has('statuses', count(TechnicalPlanStatus::cases())));
    }

    public function test_an_approved_plans_details_offer_a_recording_download_link(): void
    {
        $this->configureLibrary();
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->for($author, 'user')->create();
        PerformanceRecording::factory()->for($plan->performance)->forItem('a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6')->create();

        $this->actingAs($author)
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recordingDownload.performanceId', $plan->performance_id)
                ->where('recordingDownload.lifetimeDays', 30));
    }

    public function test_a_plans_details_link_the_plan_it_was_copied_from_for_a_reader_who_may_open_it(): void
    {
        $user = User::factory()->create();
        $performance = Performance::factory()
            ->for(Format::factory()->state(['name' => 'Improgolf']))
            ->create(['date' => Carbon::parse('2026-09-12 19:00', 'Europe/Tallinn'), 'title' => null]);
        $source = TechnicalPlan::factory()->for($performance)->submitted()->create(['user_id' => $user->id]);
        $copy = TechnicalPlan::factory()->submitted()->create([
            'user_id' => $user->id,
            'copied_from_plan_id' => $source->id,
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.show', $copy))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('copiedFrom.label', 'Improgolf · 12.09.2026')
                ->where('copiedFrom.url', route('technical-plans.show', $source)));
    }

    public function test_a_plans_details_name_without_linking_a_source_the_reader_may_not_open(): void
    {
        $user = User::factory()->create();
        $source = TechnicalPlan::factory()->submitted()->create();
        $copy = TechnicalPlan::factory()->submitted()->create([
            'user_id' => $user->id,
            'copied_from_plan_id' => $source->id,
        ]);

        $this->actingAs($user)
            ->get(route('technical-plans.show', $copy))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('copiedFrom.label', fn (string $label) => $label !== '')
                ->where('copiedFrom.url', null));
    }

    public function test_a_plan_started_blank_names_no_source_in_its_details(): void
    {
        $user = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('copiedFrom', null));
    }

    public function test_an_unapproved_plans_details_offer_no_download_link(): void
    {
        $this->configureLibrary();
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->for($author, 'user')->create();
        PerformanceRecording::factory()->for($plan->performance)->forItem('a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6')->create();

        $this->actingAs($author)
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('recordingDownload', null));
    }

    public function test_a_plan_for_a_night_without_a_recording_offers_no_download_link(): void
    {
        $this->configureLibrary();
        $plan = TechnicalPlan::factory()->approved()->create();

        $this->actingAs($this->technician())
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('recordingDownload', null));
    }

    public function test_a_plans_details_give_the_date_it_was_approved_even_once_archived(): void
    {
        $plan = TechnicalPlan::factory()->approved()->create();
        $plan->forceFill(['approved_at' => '2026-07-21 09:30:00'])->save();
        $plan->update(['status' => TechnicalPlanStatus::Archived]);

        $this->actingAs($this->technician())
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('plan.approvedAt', '2026-07-21T09:30:00+00:00'));
    }

    public function test_a_plans_details_name_the_night_it_is_filed_under(): void
    {
        $format = Format::factory()->create(['name' => 'Festival 2026']);
        $performance = Performance::factory()->create([
            'format_id' => $format->id,
            // A guest act on an evening several groups share, where the format's
            // name alone would not say which act the plan is for.
            'title' => 'Märtu10',
        ]);

        $plan = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => $performance->id,
        ]);

        $this->actingAs($this->technician())
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('plan.performanceId', $performance->id)
                ->where('plan.performanceName', 'Festival 2026 — Märtu10'));
    }

    /**
     * The crew reading a submitted plan needs to know whose night it is, so the
     * details page names whoever the import has signed on to run it.
     */
    public function test_a_plans_details_name_the_nights_technicians(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $plan->performance->staff()->attach(
            User::factory()->create(['name' => 'Tiit Tehnik']),
            ['role' => PerformanceStaffRole::Technician->value],
        );
        $plan->performance->staff()->attach(
            User::factory()->create(['name' => 'Arne Õhtujuht']),
            ['role' => PerformanceStaffRole::Host->value],
        );

        $this->actingAs($this->technician())
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('plan.technicians', ['Tiit Tehnik']));
    }

    public function test_a_plans_details_name_nobody_when_the_night_is_unstaffed(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs($this->technician())
            ->get(route('technical-plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('plan.technicians', []));
    }

    public function test_the_details_page_offers_a_technician_the_nights_a_plan_may_be_moved_to(): void
    {
        $upcoming = Performance::factory()->create(['date' => now()->addDays(10)]);

        // Imported and not reviewed yet: its date may be wrong or the evening
        // may not be happening, so it is no night to file a plan under.
        $unreviewed = Performance::factory()->draft()->create(['date' => now()->addDays(11)]);

        // Long played, and nobody is re-filing a plan under it.
        $longPast = Performance::factory()->create(['date' => now()->subMonths(6)]);

        $plan = TechnicalPlan::factory()->submitted()->create();

        $offered = $this->offeredNights(
            $this->actingAs($this->technician())->get(route('technical-plans.show', $plan))->assertOk(),
        );

        $this->assertContains($upcoming->id, $offered);
        // The drawer a plan goes back to when the night it was moved to turns
        // out to be the wrong one.
        $this->assertContains(Performance::placeholder()->id, $offered);
        $this->assertNotContains($unreviewed->id, $offered);
        $this->assertNotContains($longPast->id, $offered);
    }

    public function test_the_details_page_offers_the_night_the_plan_is_already_filed_under_however_old(): void
    {
        $longPast = Performance::factory()->create(['date' => now()->subMonths(6)]);

        $plan = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => $longPast->id,
        ]);

        // The picker has to be able to show what the plan says now, whatever
        // the reach of the rest of the listing.
        $this->assertContains($longPast->id, $this->offeredNights(
            $this->actingAs($this->technician())->get(route('technical-plans.show', $plan))->assertOk(),
        ));
    }

    public function test_the_details_page_offers_a_plain_user_no_nights_at_all(): void
    {
        $user = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $user->id]);

        Performance::factory()->create(['date' => now()->addDays(10)]);

        // They may read their own plan, but not move it, so the picker is never
        // shown and the listing behind it is a query answered for nothing.
        $this->assertSame([], $this->offeredNights(
            $this->actingAs($user)->get(route('technical-plans.show', $plan))->assertOk(),
        ));
    }

    public function test_guests_cannot_move_a_plan_to_another_performance(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();
        $performance = Performance::factory()->create();

        $this->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $performance->id])
            ->assertRedirect(route('login'));
    }

    public function test_a_plans_own_author_cannot_move_it_to_another_performance(): void
    {
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $author->id]);
        $performance = Performance::factory()->create();

        // Reading the plan and saying which night it belongs to are separate
        // rights: the second is the crew's alone.
        $this->actingAs($author)
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $performance->id])
            ->assertForbidden();

        $this->assertNotSame($performance->id, $plan->fresh()->performance_id);
    }

    public function test_technicians_can_move_a_plan_to_another_performance(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::placeholder()->id,
        ]);

        $performance = Performance::factory()->create(['date' => now()->addDays(10)]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $performance->id])
            ->assertRedirect(route('technical-plans.show', $plan));

        $this->assertSame($performance->id, $plan->fresh()->performance_id);
    }

    public function test_moving_a_plan_to_another_performance_moves_it_on_a_revision(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create(['revision' => 2]);
        $performance = Performance::factory()->create(['date' => now()->addDays(10)]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $performance->id]);

        $this->assertSame(3, $plan->fresh()->revision);
    }

    public function test_picking_the_night_a_plan_is_already_under_keeps_its_revision(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create(['revision' => 2]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $plan->performance_id]);

        $this->assertSame(2, $plan->fresh()->revision);
    }

    public function test_confirming_a_plan_keeps_its_revision(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create(['revision' => 2]);

        $this->actingAs($this->technician())
            ->postJson(route('technical-plan.confirm', $plan))
            ->assertOk();

        $this->assertSame(2, $plan->fresh()->revision);
    }

    public function test_the_overview_and_the_details_page_show_the_revision(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create(['revision' => 5]);
        $technician = $this->technician();

        $this->actingAs($technician)
            ->get(route('technical-plans.index'))
            ->assertInertia(fn (Assert $page) => $page->where('plans.0.revision', 5));

        $this->actingAs($technician)
            ->get(route('technical-plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('plan.revision', 5));
    }

    public function test_moving_a_plan_to_another_performance_dispatches_an_event(): void
    {
        Event::fake([TechnicalPlanPerformanceChanged::class]);

        $wasFiledUnder = Performance::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => $wasFiledUnder->id,
        ]);

        $performance = Performance::factory()->create(['date' => now()->addDays(10)]);
        $technician = $this->technician();

        $this->actingAs($technician)
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $performance->id]);

        Event::assertDispatched(
            TechnicalPlanPerformanceChanged::class,
            fn (TechnicalPlanPerformanceChanged $event): bool => $event->plan->is($plan)
                && $event->previousPerformance?->is($wasFiledUnder) === true
                && $event->newPerformance->is($performance)
                && $event->changedBy->is($technician),
        );
    }

    public function test_filing_a_plan_under_the_night_it_already_names_changes_nothing(): void
    {
        Event::fake([TechnicalPlanPerformanceChanged::class]);

        $performance = Performance::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => $performance->id,
        ]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $performance->id])
            ->assertRedirect(route('technical-plans.show', $plan));

        Event::assertNotDispatched(TechnicalPlanPerformanceChanged::class);
    }

    public function test_a_plan_cannot_be_moved_to_a_performance_nobody_has_vouched_for(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();
        $unreviewed = Performance::factory()->draft()->create();

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => $unreviewed->id])
            ->assertSessionHasErrors('performance_id');

        $this->assertNotSame($unreviewed->id, $plan->fresh()->performance_id);
    }

    public function test_a_plan_cannot_be_moved_to_a_performance_that_does_not_exist(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();
        $performanceId = $plan->performance_id;

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-performance', $plan), ['performance_id' => 404_404])
            ->assertSessionHasErrors('performance_id');

        $this->assertSame($performanceId, $plan->fresh()->performance_id);
    }

    public function test_guests_cannot_change_a_plans_status(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value])
            ->assertRedirect(route('login'));
    }

    public function test_users_without_the_permission_cannot_change_a_plans_status(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value])
            ->assertForbidden();

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->fresh()->status);
    }

    public function test_a_team_member_who_may_read_a_plan_still_cannot_change_its_status(): void
    {
        $user = User::factory()->create();
        $team = $this->teamOf($user, 'Märold');
        $format = Format::factory()->create(['team_id' => $team->id]);

        $plan = TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()->create(['format_id' => $format->id]),
        ]);

        // Reading the plan and moving it along are separate rights: the group
        // reaches its own plans, the crew alone says where one has got to.
        $this->actingAs($user)
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value])
            ->assertForbidden();

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->fresh()->status);
    }

    public function test_technicians_can_change_a_plans_status(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value])
            ->assertRedirect(route('technical-plans.show', $plan));

        $this->assertSame(TechnicalPlanStatus::Received, $plan->fresh()->status);
    }

    public function test_changing_a_plans_status_dispatches_an_event(): void
    {
        Event::fake([TechnicalPlanStatusChanged::class]);

        $plan = TechnicalPlan::factory()->submitted()->create();
        $technician = $this->technician();

        $this->actingAs($technician)
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value]);

        Event::assertDispatched(
            TechnicalPlanStatusChanged::class,
            fn (TechnicalPlanStatusChanged $event): bool => $event->plan->is($plan)
                && $event->previousStatus === TechnicalPlanStatus::Submitted
                && $event->newStatus === TechnicalPlanStatus::Received
                && $event->changedBy->is($technician),
        );
    }

    public function test_moving_a_plan_from_submitted_to_received_mails_its_author(): void
    {
        Notification::fake();
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $author = User::factory()->create();
        $technician = $this->technician();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $author->id]);

        $this->actingAs($technician)
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value]);

        Notification::assertSentTo(
            $author,
            fn (TechnicalPlanReceived $notification): bool => $notification->plan->is($plan)
                && $notification->confirmedBy->is($technician),
        );
    }

    public function test_a_plan_with_no_author_mails_no_one_when_received(): void
    {
        Notification::fake();

        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => null]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value]);

        Notification::assertNothingSent();
    }

    public function test_moving_a_plan_between_any_other_statuses_mails_no_one(): void
    {
        Notification::fake();

        $draft = TechnicalPlan::factory()->create(['status' => TechnicalPlanStatus::Draft]);
        $received = TechnicalPlan::factory()->create(['status' => TechnicalPlanStatus::Received]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-status', $draft), ['status' => TechnicalPlanStatus::Submitted->value]);

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-status', $received), ['status' => TechnicalPlanStatus::Archived->value]);

        Notification::assertNothingSent();
    }

    public function test_the_received_mail_carries_the_plan_its_status_and_who_confirmed_it(): void
    {
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $author = User::factory()->create(['email' => 'mart@naide.ee']);
        $confirmedBy = User::factory()->create(['name' => 'Tiit Tehnik']);
        $team = Team::factory()->create();
        $format = Format::factory()->create(['team_id' => $team->id, 'name' => 'Festival 2026']);
        $performance = Performance::factory()->create(['format_id' => $format->id, 'date' => '2026-08-10']);
        $plan = TechnicalPlan::factory()->create([
            'status' => TechnicalPlanStatus::Received,
            'user_id' => $author->id,
            'performance_id' => $performance->id,
        ]);

        $mail = (new TechnicalPlanReceived($plan, $confirmedBy))->toMail($author);
        $html = $mail->render();

        $this->assertStringContainsString('Festival 2026', $mail->subject);
        $this->assertStringContainsString('Festival 2026', $html);
        $this->assertStringContainsString(route('technical-plan.public', $plan), $html);
        $this->assertStringContainsString(TechnicalPlanStatus::Received->label(), $html);
        $this->assertStringContainsString('Tiit Tehnik', $html);
    }

    public function test_the_received_mail_includes_the_performances_own_title_when_set(): void
    {
        $author = User::factory()->create();
        $confirmedBy = User::factory()->create();
        $team = Team::factory()->create();
        $format = Format::factory()->create(['team_id' => $team->id, 'name' => 'Festival 2026']);
        $performance = Performance::factory()->create(['format_id' => $format->id, 'title' => 'Märtu10']);
        $plan = TechnicalPlan::factory()->create([
            'status' => TechnicalPlanStatus::Received,
            'user_id' => $author->id,
            'performance_id' => $performance->id,
        ]);

        $mail = (new TechnicalPlanReceived($plan, $confirmedBy))->toMail($author);

        $this->assertStringContainsString('Festival 2026 — Märtu10', $mail->render());
    }

    public function test_the_received_mail_does_not_cc_the_author_who_is_the_technical_team(): void
    {
        $author = User::factory()->create(['email' => 'tehnikud@ruutu10.ee']);
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $plan = TechnicalPlan::factory()->create(['status' => TechnicalPlanStatus::Received, 'user_id' => $author->id]);

        $mail = (new TechnicalPlanReceived($plan, $author))->toMail($author);

        $this->assertSame([], $mail->cc);
    }

    public function test_a_plans_status_must_be_a_known_value(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-status', $plan), ['status' => 'not-a-status'])
            ->assertSessionHasErrors('status');

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->fresh()->status);
    }

    public function test_guests_cannot_confirm_a_plan(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->postJson(route('technical-plan.confirm', $plan))->assertUnauthorized();

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->fresh()->status);
    }

    public function test_a_plans_own_author_cannot_confirm_it(): void
    {
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $author->id]);

        $this->actingAs($author)
            ->postJson(route('technical-plan.confirm', $plan))
            ->assertForbidden();

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->fresh()->status);
    }

    public function test_technicians_can_confirm_a_submitted_plan_in_one_click(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs($this->technician())
            ->postJson(route('technical-plan.confirm', $plan))
            ->assertOk()
            ->assertExactJson(['status' => TechnicalPlanStatus::Received->value]);

        $this->assertSame(TechnicalPlanStatus::Received, $plan->fresh()->status);
    }

    public function test_confirming_a_plan_dispatches_the_same_event_as_the_status_picker(): void
    {
        Event::fake([TechnicalPlanStatusChanged::class]);

        $plan = TechnicalPlan::factory()->submitted()->create();
        $technician = $this->technician();

        $this->actingAs($technician)->postJson(route('technical-plan.confirm', $plan));

        Event::assertDispatched(
            TechnicalPlanStatusChanged::class,
            fn (TechnicalPlanStatusChanged $event): bool => $event->plan->is($plan)
                && $event->previousStatus === TechnicalPlanStatus::Submitted
                && $event->newStatus === TechnicalPlanStatus::Received
                && $event->changedBy->is($technician),
        );
    }

    public function test_confirming_a_plan_mails_its_author(): void
    {
        Notification::fake();

        $author = User::factory()->create();
        $technician = $this->technician();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $author->id]);

        $this->actingAs($technician)->postJson(route('technical-plan.confirm', $plan));

        Notification::assertSentTo(
            $author,
            fn (TechnicalPlanReceived $notification): bool => $notification->plan->is($plan)
                && $notification->confirmedBy->is($technician),
        );
    }

    public function test_a_technician_confirming_their_own_plan_is_not_mailed_about_it(): void
    {
        Notification::fake();

        $technician = $this->technician();
        $plan = TechnicalPlan::factory()->submitted()->create(['user_id' => $technician->id]);

        $this->actingAs($technician)
            ->postJson(route('technical-plan.confirm', $plan))
            ->assertOk();

        $this->assertSame(TechnicalPlanStatus::Received, $plan->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_confirming_an_already_confirmed_plan_changes_nothing_and_mails_no_one(): void
    {
        Event::fake([TechnicalPlanStatusChanged::class]);

        $plan = TechnicalPlan::factory()->create(['status' => TechnicalPlanStatus::Received]);

        $this->actingAs($this->technician())
            ->postJson(route('technical-plan.confirm', $plan))
            ->assertOk()
            ->assertExactJson(['status' => TechnicalPlanStatus::Received->value]);

        Event::assertNotDispatched(TechnicalPlanStatusChanged::class);
    }

    public function test_a_plan_that_was_never_submitted_or_is_archived_cannot_be_confirmed(): void
    {
        Event::fake([TechnicalPlanStatusChanged::class]);

        $technician = $this->technician();

        foreach ([TechnicalPlanStatus::Draft, TechnicalPlanStatus::Archived] as $status) {
            $plan = TechnicalPlan::factory()->create(['status' => $status]);

            $this->actingAs($technician)
                ->postJson(route('technical-plan.confirm', $plan))
                ->assertConflict()
                ->assertJsonPath('status', $status->value);

            $this->assertSame($status, $plan->fresh()->status);
        }

        Event::assertNotDispatched(TechnicalPlanStatusChanged::class);
    }

    /**
     * A media library to fetch recordings from, as far as the screens care.
     */
    private function configureLibrary(): void
    {
        config()->set('services.jellyfin.url', 'https://jellyfin.test');
        config()->set('services.jellyfin.api_key', 'test-key');
        config()->set('services.jellyfin.download_link_lifetime_days', 30);
    }

    /**
     * The ids of the nights a plan's details page offers to move it to.
     *
     * @return array<int, int>
     */
    private function offeredNights(TestResponse $response): array
    {
        return array_column($response->viewData('page')['props']['performances'], 'value');
    }
}
