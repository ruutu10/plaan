<?php

namespace Tests\Feature;

use App\Enums\PerformanceStaffRole;
use App\Enums\TeamRole;
use App\Enums\TechnicalPlanStatus;
use App\Http\Requests\StoreTechnicalPlanRequest;
use App\Http\Resources\PlanDocument;
use App\Http\Resources\TechnicalPlan as TechnicalPlanResource;
use App\Models\Format;
use App\Models\PendingUpload;
use App\Models\Performance;
use App\Models\Team;
use App\Models\TechnicalPlan;
use App\Models\User;
use App\Notifications\TechnicalPlanSubmitted;
use App\Services\TechnicalPlanReviewer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class TechnicalPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    /**
     * The night the default payload is for. Every plan names a performance, so
     * the tests that are not about *which* one share this.
     */
    private ?Performance $performance = null;

    protected function setUp(): void
    {
        parent::setUp();

        // The whole plan flow sits behind authentication; sign a user in so
        // the guarded endpoints are reachable.
        $this->user = User::factory()->create(['email' => 'mart@naide.ee']);
        $this->actingAs($this->user);
    }

    /**
     * A minimal, valid plan payload as sent by the wizard.
     *
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'token' => null,
            'submit' => false,
            'meta' => [
                'performanceId' => $this->defaultPerformance()->id,
                'performer' => 'Märold',
                'formatName' => 'Festival 2026',
                'performanceDate' => '2026-08-01',
                'duration' => 25,
                'description' => 'Improetendus kolmes osas.',
            ],
            'sound' => [
                'micsMode' => 'yes',
                'micsDetail' => '2 käsimikrofoni',
                'musicianMode' => 'no',
                'musicianDetail' => '',
            ],
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Lavale tulek', 'light' => 'Soe üldvalgus', 'sounds' => [], 'sound' => '', 'notes' => ''],
            ],
            'equipment' => [
                'items' => [
                    ['id' => 'e1', 'name' => 'Suitsumasin', 'use' => 'Lavaletuleku ajal'],
                ],
                'smoke' => 'yes',
                'suggestions' => 'yes',
                'suggestNote' => '',
            ],
            'extra' => [
                'notes' => 'Palun jälgida ajakava.',
                'files' => [],
            ],
        ], $overrides);
    }

    /**
     * The performance {@see validPayload()} attaches its plan to, registered
     * once and reused, so a test that posts several payloads is not quietly
     * writing them for different nights.
     */
    private function defaultPerformance(): Performance
    {
        return $this->performance ??= Performance::factory()->create();
    }

    public function test_the_landing_page_renders_the_wizard(): void
    {
        $response = $this->get(route('technical-plan.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('TechnicalPlan')
            ->where('initialPlan', null)
            ->has('config.deadlineHours')
            ->has('config.techEmail')
            ->has('config.allowedExtensions')
            ->has('config.maxFileSize'));
    }

    public function test_a_plan_can_be_stored_and_returns_a_token(): void
    {
        $performance = Performance::factory()->create();

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => $performance->id],
        ]));

        $response->assertOk();
        $response->assertJsonStructure(['token', 'status', 'publicUrl', 'files']);
        $year = date('Y');
        $this->assertStringStartsWith('R10-'.$year.'-', $response->json('token'));
        $this->assertSame('draft', $response->json('status'));

        $this->assertDatabaseHas('technical_plans', [
            'performance_id' => $performance->id,
            'status' => 'draft',
        ]);

        $plan = TechnicalPlan::first();
        $this->assertSame('mart@naide.ee', $plan->user->email);
        $this->assertSame($performance->id, $plan->performance_id);
        $this->assertSame('yes', $plan->sound['micsMode']);
        $this->assertCount(1, $plan->scenes);
        $this->assertSame('Suitsumasin', $plan->equipment['items'][0]['name']);
    }

    public function test_storing_refuses_a_plan_without_a_performance(): void
    {
        // Everything naming a plan — the format, the group, the date, the running
        // time — is read off its performance, so a plan without one is a plan
        // nobody can place. A performer whose night is not on the books picks
        // the stand-in performance instead.
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => null],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('meta.performanceId', $response->json('errors'));
        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_a_plan_can_be_stored_for_the_stand_in_performance(): void
    {
        $placeholder = Performance::placeholder();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => $placeholder->id],
        ]))->assertOk();

        $plan = TechnicalPlan::first();
        $this->assertSame($placeholder->id, $plan->performance_id);
        $this->assertSame(Format::PLACEHOLDER_NAME, $plan->performance->format->name);
    }

    public function test_storing_links_the_selected_performance(): void
    {
        $performance = $this->defaultPerformance();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => $performance->id],
        ]))->assertOk();

        $this->assertSame(1, Performance::count());
        $this->assertSame($performance->id, TechnicalPlan::first()->performance_id);
    }

    public function test_storing_rejects_an_unknown_performance(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => 999],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('meta.performanceId', $response->json('errors'));
        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_storing_links_the_plan_to_the_authenticated_user(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload())->assertOk();

        // The plan is tied to the signed-in user, not to any e-mail in the body.
        $this->assertSame($this->user->id, TechnicalPlan::first()->user_id);
        $this->assertSame(1, User::count());
    }

    public function test_storing_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload());

        $response->assertUnauthorized();
        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_submitting_marks_the_plan_as_submitted(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]));

        $response->assertOk();
        $this->assertSame('submitted', $response->json('status'));

        $plan = TechnicalPlan::first();
        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->status);
        $this->assertNotNull($plan->submitted_at);
    }

    public function test_submitting_requires_a_description_of_the_microphones(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'sound' => ['micsMode' => 'yes', 'micsDetail' => ''],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('sound.micsDetail', $response->json('errors'));
        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_submitting_requires_a_description_of_the_musician(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'sound' => ['musicianMode' => 'yes', 'musicianDetail' => null],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('sound.musicianDetail', $response->json('errors'));
        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_submitting_asks_for_no_description_of_what_is_not_used(): void
    {
        // Neither question was answered "jah", so neither owes a description.
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'sound' => [
                'micsMode' => 'no',
                'micsDetail' => '',
                'musicianMode' => 'no',
                'musicianDetail' => null,
            ],
        ]));

        $response->assertOk();
        $this->assertSame(TechnicalPlanStatus::Submitted, TechnicalPlan::first()->status);
    }

    public function test_a_plan_still_being_written_may_be_saved_before_the_sound_is_described(): void
    {
        // Saving a draft — what handing out a share link does — must not demand
        // answers the performer has not got to yet.
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => false,
            'sound' => [
                'micsMode' => 'yes',
                'micsDetail' => '',
                'musicianMode' => 'yes',
                'musicianDetail' => '',
            ],
        ]));

        $response->assertOk();
        $this->assertSame(TechnicalPlanStatus::Draft, TechnicalPlan::first()->status);
    }

    public function test_saving_a_plan_the_crew_already_holds_without_submitting_leaves_it_submitted(): void
    {
        $token = $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))
            ->json('token');

        $submittedAt = TechnicalPlan::firstWhere('token', $token)->submitted_at;

        Notification::fake();

        // The wizard offers no draft save on a plan that has been handed in,
        // but the share link and the AI review both write without submitting:
        // none of them may quietly take the plan back off the crew.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'submit' => false,
            'extra' => ['notes' => 'Väike täpsustus.'],
        ]))->assertOk();

        $plan = TechnicalPlan::firstWhere('token', $token);

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->status);
        $this->assertTrue($submittedAt->equalTo($plan->submitted_at));
        $this->assertSame('Väike täpsustus.', $plan->extra['notes']);
        Notification::assertNothingSent();
    }

    public function test_storing_with_an_existing_token_updates_the_plan(): void
    {
        $first = Performance::factory()->create();
        $second = Performance::factory()->create();

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => $first->id],
        ]))->json('token');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'meta' => ['performanceId' => $second->id],
        ]))->assertOk();

        $this->assertSame(1, TechnicalPlan::count());
        $this->assertSame($second->id, TechnicalPlan::first()->performance_id);
        $this->assertSame($this->user->id, TechnicalPlan::first()->user_id);
    }

    public function test_a_link_holder_may_write_to_the_plan_it_opens(): void
    {
        Storage::fake('local');

        // A plan its owner has submitted, with a file of its own, whose public
        // link — the token — has been handed to somebody else to work on.
        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'extra' => [
                'notes' => 'Originaal',
                'files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]],
            ],
        ]))->json('token');

        // Holding the link is what lets somebody work on the plan behind it —
        // sharing it is how its author hands that out.
        $this->actingAs(User::factory()->create());

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'extra' => ['notes' => 'Ülekirjutatud', 'files' => []],
        ]))->assertOk();

        // The plan's contents follow the last person to work on it; its owner
        // stays whoever wrote it in the first place.
        $plan = TechnicalPlan::firstWhere('token', $token);
        $this->assertSame($this->user->id, $plan->user_id);
        $this->assertSame('Ülekirjutatud', $plan->extra['notes']);
    }

    public function test_storing_over_a_team_mates_draft_is_allowed(): void
    {
        // An unfinished plan for one of the user's teams: unlike copying it as
        // the basis for a new plan, fixing it is exactly what a draft is for.
        $teamMate = User::factory()->create();
        $draft = TechnicalPlan::factory()->for($teamMate)->for($this->teamPerformance())->create();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $draft->token,
            'extra' => ['notes' => 'Ülekirjutatud'],
        ]))->assertOk();

        $draft->refresh();
        $this->assertSame('Ülekirjutatud', $draft->extra['notes']);
        $this->assertSame($teamMate->id, $draft->user_id);
    }

    public function test_a_plan_of_no_team_of_the_users_is_not_editable_without_its_key(): void
    {
        // The wizard always posts the key it opened with, so a write without
        // one cannot be reached through the API — the rule is asserted on the
        // model, which is where the guard reads it.
        $plan = TechnicalPlan::factory()->for(User::factory())->for(Performance::factory())->create();

        $this->assertFalse($plan->isEditableBy($this->user));
        $this->assertTrue($plan->isEditableBy($this->user, $plan->token));
    }

    public function test_a_technician_may_write_to_any_plan(): void
    {
        // The crew running the formats hold technical_plans.edit_all, which
        // reaches past both the key and the team the plan's night is for.
        $plan = TechnicalPlan::factory()->for(User::factory())->for(Performance::factory())->create();
        $technician = $this->technician();

        $this->assertTrue($plan->isEditableBy($technician));

        $this->actingAs($technician)
            ->postJson(route('technical-plan.store'), $this->validPayload([
                'token' => $plan->token,
                'extra' => ['notes' => 'Tehniku parandus'],
            ]))->assertOk();

        $this->assertSame('Tehniku parandus', $plan->refresh()->extra['notes']);
    }

    public function test_a_plan_is_editable_by_the_team_staging_its_format(): void
    {
        $plan = TechnicalPlan::factory()
            ->for(User::factory())
            ->for($this->teamPerformance())
            ->create();

        $this->assertTrue($plan->isEditableBy($this->user));
    }

    public function test_a_plan_is_editable_by_the_team_playing_the_slot(): void
    {
        // An Õppelava slot: the evening is somebody else's format, the act on it
        // is the user's team's — and so is the plan for it.
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        $performance = Performance::factory()
            ->for(Format::factory())
            ->create(['team_id' => $team->id, 'date' => now()->addWeek()->toDateString()]);

        $plan = TechnicalPlan::factory()->for(User::factory())->for($performance)->create();

        $this->assertTrue($plan->isEditableBy($this->user));
    }

    public function test_updating_a_team_mates_submitted_plan_leaves_its_owner_untouched(): void
    {
        $teamMate = User::factory()->create();
        $performance = $this->teamPerformance();
        $plan = TechnicalPlan::factory()->for($teamMate)->for($performance)->submitted()->create();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $plan->token,
            'meta' => ['performanceId' => $performance->id],
            'extra' => ['notes' => 'Täiendatud'],
        ]))->assertOk();

        // The plan's contents follow the last person to work on it; its owner
        // stays whoever wrote it in the first place.
        $plan->refresh();
        $this->assertSame('Täiendatud', $plan->extra['notes']);
        $this->assertSame($teamMate->id, $plan->user_id);
    }

    public function test_a_saved_plan_can_be_fetched_by_token(): void
    {
        $plan = TechnicalPlan::factory()->create();

        $response = $this->getJson(route('technical-plan.show', $plan));

        $response->assertOk();
        $response->assertJson([
            'token' => $plan->token,
            'meta' => [
                'performanceId' => $plan->performance_id,
                'performer' => $plan->performance->format->team->name,
                'formatName' => $plan->performance->format->name,
            ],
        ]);
    }

    public function test_a_plan_whose_performance_was_put_aside_can_be_fetched_by_token(): void
    {
        // Every plan names a performance, but the night can be put aside after
        // the fact — the plan itself stays readable, with the blocks its
        // performance would have filled in left empty.
        $plan = TechnicalPlan::factory()->create();
        $plan->performance->delete();
        $plan->refresh();

        $response = $this->getJson(route('technical-plan.show', $plan));

        $response->assertOk();
        $response->assertJson([
            'token' => $plan->token,
            'meta' => [
                // The plan goes on naming the night it was written for, even
                // once that night is no longer on the books.
                'performanceId' => $plan->performance_id,
                'performer' => '',
                'formatName' => '',
                'performanceDate' => '',
            ],
        ]);
    }

    public function test_the_public_link_renders_the_wizard_prefilled(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $response = $this->get(route('technical-plan.public', $plan));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('TechnicalPlan')
            ->where('initialPlan.token', $plan->token)
            ->where('initialPlan.meta.performer', $plan->performance->format->team->name));
    }

    public function test_the_plan_links_its_performance_for_a_reader_who_may_open_it(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->actingAs($this->technician())
            ->get(route('technical-plan.public', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPlan.meta.performanceUrl', route('formats.performances.show', [
                    $plan->performance->format_id,
                    $plan->performance_id,
                ])));
    }

    public function test_the_plan_does_not_link_a_performance_the_reader_may_not_open(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->get(route('technical-plan.public', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPlan.meta.performanceUrl', null));

        $this->getJson(route('technical-plan.show', $plan))
            ->assertJsonPath('meta.performanceUrl', null);
    }

    public function test_a_guest_on_the_public_link_is_not_handed_the_performance_link(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        auth()->logout();

        $this->get(route('technical-plan.public', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPlan.meta.performanceUrl', null));
    }

    public function test_the_author_of_a_draft_carries_on_writing_it_at_its_own_address(): void
    {
        // Where saving a draft leaves the wizard: the plan has an address of
        // its own now, and the author coming back to it must land in a wizard
        // they can still write in rather than on a read-only copy of their own
        // half-finished plan.
        $token = $this->postJson(route('technical-plan.store'), $this->validPayload())->json('token');

        $plan = TechnicalPlan::firstWhere('token', $token);

        $this->get(route('technical-plan.public', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TechnicalPlan')
                ->where('initialPlan.token', $token)
                ->where('initialPlan.status', TechnicalPlanStatus::Draft->value)
                ->where('canEdit', true));
    }

    public function test_a_plan_names_its_author_as_the_contact_whoever_opens_it(): void
    {
        // The document's contact is the person who handed the plan in — not
        // the technician, team-mate or admin reading it — so it says the same
        // thing on screen as it did in the mail.
        $author = User::factory()->create(['email' => 'esineja@naide.ee']);
        $plan = TechnicalPlan::factory()->submitted()->for($author)->create();

        $response = $this->get(route('technical-plan.public', $plan));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('initialPlan.authorEmail', 'esineja@naide.ee'));
    }

    public function test_the_public_link_does_not_hand_a_guest_the_author_email(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        auth()->logout();

        $response = $this->get(route('technical-plan.public', $plan));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('initialPlan.authorEmail', null));
    }

    public function test_the_public_link_opens_the_wizard_on_the_review_step(): void
    {
        // The plan behind the link is already filled in, so it should open on
        // the review step instead of making the visitor click through every
        // step to see the content the link was for.
        $plan = TechnicalPlan::factory()->submitted()->create();

        $response = $this->get(route('technical-plan.public', $plan));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('TechnicalPlan')
            ->where('initialStep', 6));
    }

    public function test_the_public_link_opens_the_plan_without_an_account(): void
    {
        // The point of the link: its holder reads the plan, they do not have
        // to be — or become — anybody to do it.
        $plan = TechnicalPlan::factory()->submitted()->create();

        auth()->logout();

        $response = $this->get(route('technical-plan.public', $plan));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('TechnicalPlan')
            ->where('initialPlan.token', $plan->token)
            ->where('initialStep', 6)
            ->where('canEdit', false));
    }

    public function test_the_public_link_offers_editing_to_a_signed_in_visitor(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->get(route('technical-plan.public', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('canEdit', true));
    }

    public function test_the_public_link_opens_an_archived_plan_read_only_for_its_author(): void
    {
        // The plan's night has been played: even its own author reads it as
        // a record rather than reopening it in the wizard.
        $plan = TechnicalPlan::factory()->for($this->user)->archived()->create();

        $this->get(route('technical-plan.public', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPlan.status', TechnicalPlanStatus::Archived->value)
                ->where('canEdit', false));
    }

    public function test_the_public_link_opens_an_archived_plan_read_only_for_the_crew(): void
    {
        $this->user->givePermissionTo(TechnicalPlan::EDIT_ALL_PERMISSION);
        $plan = TechnicalPlan::factory()->archived()->create();

        $this->get(route('technical-plan.public', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
    }

    public function test_saving_over_an_archived_plan_is_refused(): void
    {
        // A wizard loaded before the plan was archived still holds its key;
        // the save it sends must not rewrite the record of a night played.
        $token = $this->savePlan()->json('token');
        $plan = TechnicalPlan::firstWhere('token', $token);
        $plan->update(['status' => TechnicalPlanStatus::Archived]);

        $this->savePlan([
            'token' => $token,
            'extra' => ['notes' => 'Hiline muudatus.'],
        ])
            ->assertStatus(409)
            ->assertJson(['archived' => true]);

        $plan->refresh();
        $this->assertSame(TechnicalPlanStatus::Archived, $plan->status);
        $this->assertNotSame('Hiline muudatus.', $plan->extra['notes'] ?? null);
        $this->assertSame(1, $plan->revision);
    }

    public function test_submitting_an_archived_plan_is_refused_and_tells_nobody(): void
    {
        $token = $this->savePlan()->json('token');
        $plan = TechnicalPlan::firstWhere('token', $token);
        $plan->update(['status' => TechnicalPlanStatus::Archived]);

        Notification::fake();

        $this->savePlan(['token' => $token, 'submit' => true])->assertStatus(409);

        $this->assertSame(TechnicalPlanStatus::Archived, $plan->refresh()->status);
        Notification::assertNothingSent();
    }

    public function test_the_public_link_sends_a_login_back_to_the_plan(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        auth()->logout();

        $this->get(route('technical-plan.public', $plan));

        $this->assertSame(
            route('technical-plan.public', $plan),
            session('url.intended'),
        );
    }

    public function test_a_guest_cannot_write_to_a_plan_they_hold_the_link_to(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create(['extra' => ['notes' => 'Originaal']]);

        auth()->logout();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $plan->token,
            'extra' => ['notes' => 'Ülekirjutatud'],
        ]))->assertUnauthorized();

        $this->assertSame('Originaal', $plan->refresh()->extra['notes']);
    }

    public function test_the_public_link_never_hands_the_wizard_null_text(): void
    {
        // Every wizard field is optional, so a stored plan can hold nulls where
        // the frontend's `Plan` shape promises text. The wizard trims those
        // fields as it renders, so a null would break the review step.
        $plan = TechnicalPlan::factory()->submitted()->create([
            'sound' => ['micsMode' => null, 'micsDetail' => null, 'musicianMode' => null, 'musicianDetail' => null],
            'scenes' => [['id' => null, 'name' => null, 'light' => null, 'sounds' => null, 'sound' => null, 'notes' => null]],
            'equipment' => [
                'items' => [['id' => null, 'name' => null, 'use' => null]],
                'smoke' => null,
                'suggestions' => null,
                'suggestNote' => null,
            ],
            'extra' => ['notes' => null],
        ]);

        $response = $this->get(route('technical-plan.public', $plan));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('initialPlan.sound.micsDetail', '')
            ->where('initialPlan.sound.musicianDetail', '')
            ->where('initialPlan.scenes.0.name', '')
            ->where('initialPlan.scenes.0.light', '')
            ->where('initialPlan.scenes.0.sounds', [])
            ->where('initialPlan.scenes.0.sound', '')
            ->where('initialPlan.scenes.0.notes', '')
            ->where('initialPlan.equipment.items.0.name', '')
            ->where('initialPlan.equipment.items.0.use', '')
            ->where('initialPlan.equipment.suggestNote', '')
            ->where('initialPlan.extra.notes', '')
            // The choice fields fall back to the wizard's own defaults, and the
            // ids stay set — they key the rendered rows.
            ->where('initialPlan.sound.micsMode', 'no')
            ->where('initialPlan.sound.musicianMode', 'no')
            ->where('initialPlan.equipment.smoke', 'yes')
            ->where('initialPlan.equipment.suggestions', 'yes')
            ->where('initialPlan.scenes.0.id', 'stseen-1')
            ->where('initialPlan.equipment.items.0.id', 'seade-1'));
    }

    public function test_the_performances_endpoint_returns_only_upcoming_performances(): void
    {
        $upcoming = Performance::factory()
            ->playedAt('improkeskus')
            ->for(Format::factory()->state(['name' => 'Tulevane etendus']))
            ->create();
        Performance::factory()->past()->for(Format::factory()->state(['name' => 'Möödunud etendus']))->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(1, 'results');
        $response->assertJsonFragment([
            'id' => $upcoming->id,
            'formatName' => 'Tulevane etendus',
            'performer' => $upcoming->format->team->name,
            // A plan for a night at a rented hall is written against a
            // different room than one at home, so the picker says which.
            'location' => 'improkeskus',
        ]);
        $response->assertJsonMissing(['formatName' => 'Möödunud etendus']);
    }

    public function test_the_performances_endpoint_always_offers_the_stand_in_performance(): void
    {
        // A performer whose night is not on the books still has to be able to
        // hand a plan in, so the stand-in is offered beside the list rather
        // than in it — it is not an evening anybody is playing.
        $upcoming = Performance::factory()->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(1, 'results');
        $response->assertJsonPath('results.0.id', $upcoming->id);
        $response->assertJsonPath('placeholder.id', Performance::placeholder()->id);
        $response->assertJsonPath('placeholder.formatName', Format::PLACEHOLDER_NAME);
    }

    public function test_the_performances_endpoint_says_which_nights_owe_no_plan(): void
    {
        // Still on offer, and marked: a plan for a night that runs itself is
        // taken just the same, it is simply not owed.
        $optional = Performance::factory()
            ->for(Format::factory()->withoutMandatoryTechnicalPlan()->state(['name' => 'Õppelava']))
            ->create();
        $expected = Performance::factory()->for(Format::factory()->state(['name' => 'Öine impro']))->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(2, 'results');
        $response->assertJsonFragment(['id' => $optional->id, 'technicalPlanMandatory' => false]);
        $response->assertJsonFragment(['id' => $expected->id, 'technicalPlanMandatory' => true]);
    }

    public function test_the_performances_endpoint_leaves_out_the_ones_waiting_to_be_reviewed(): void
    {
        $reviewed = Performance::factory()->for(Format::factory()->state(['name' => 'Üle vaadatud']))->create();
        Performance::factory()->draft()->for(Format::factory()->state(['name' => 'Ülevaatamata']))->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(1, 'results');
        $response->assertJsonPath('results.0.id', $reviewed->id);
        $response->assertJsonMissing(['formatName' => 'Ülevaatamata']);
    }

    public function test_the_performances_endpoint_names_the_group_playing_each_act(): void
    {
        // An evening several groups share is one format with a row per act, and
        // each row has to say who is playing it — otherwise the picker offers
        // four identical lines.
        $evening = Format::factory()->create(['name' => 'Õppelava']);
        $marturu = Team::factory()->create(['name' => 'Märtu10']);

        $act = Performance::factory()->for($evening)->performedBy($marturu, 'Märtu10')->create();
        $house = Performance::factory()->for($evening)->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $act->id,
            'formatName' => 'Õppelava',
            'title' => 'Märtu10',
            'performer' => 'Märtu10',
        ]);

        // An act with no group of its own is still the format's own.
        $response->assertJsonFragment([
            'id' => $house->id,
            'title' => null,
            'performer' => $evening->team->name,
        ]);
    }

    public function test_every_upcoming_performance_of_a_format_is_listed_separately(): void
    {
        // The picker lists performances, not formats: a format staged twice is two
        // rows, told apart by their dates, each carrying the format's own details.
        $format = Format::factory()->create(['name' => 'Kahel õhtul']);
        Performance::factory()->for($format)->create(['date' => now()->addWeek()->toDateString(), 'duration' => 60]);
        Performance::factory()->for($format)->create(['date' => now()->addWeeks(2)->toDateString(), 'duration' => 90]);

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(2, 'results');
        $this->assertSame(
            ['Kahel õhtul', 'Kahel õhtul'],
            array_column($response->json('results'), 'formatName'),
        );
        // Ordered by date, and each keeps its own duration.
        $this->assertSame(
            [now()->addWeek()->toDateString(), now()->addWeeks(2)->toDateString()],
            array_column($response->json('results'), 'performanceDate'),
        );
        $this->assertSame([60, 90], array_column($response->json('results'), 'duration'));
    }

    public function test_performances_surface_the_users_prior_plans_for_the_same_format(): void
    {
        // One format, staged twice: the upcoming one, and a past one the user
        // handed a plan in for.
        $format = Format::factory()->create(['name' => 'Kevadetendus']);
        $upcoming = Performance::factory()->for($format)->create(['date' => now()->addWeek()->toDateString()]);
        $past = Performance::factory()->for($format)->past()->create();

        $ownPlan = TechnicalPlan::factory()->for($this->user)->for($past)->submitted()->create();

        // Noise that must NOT be offered as a copy source:
        TechnicalPlan::factory()->for($past)->submitted()->create(); // another team's plan
        TechnicalPlan::factory()->for($this->user)->submitted()->create([ // different format
            'performance_id' => Performance::factory()->past()->create(),
        ]);
        TechnicalPlan::factory()->for($this->user)->create([ // unsubmitted draft, same format
            'performance_id' => Performance::factory()->for($format)->past()->create(),
        ]);
        TechnicalPlan::factory()->for($this->user)->for($upcoming)->submitted()->create(); // their own, for this very performance

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(1, 'results');

        $priorPlans = $response->json('results.0.priorPlans');
        $this->assertCount(1, $priorPlans);
        $this->assertSame($ownPlan->token, $priorPlans[0]['token']);
        $this->assertSame($past->startsAt()->format('d.m.Y'), $priorPlans[0]['label']);
        // A plan of the user's own does not need to say who wrote it.
        $this->assertNull($priorPlans[0]['author']);
    }

    public function test_a_prior_plans_label_names_the_performance_it_was_written_for(): void
    {
        // A format staged on evenings shared with other acts: two past performances
        // on the same format, told apart by the name the board gave each act.
        $format = Format::factory()->create(['name' => 'Kevadetendus']);
        Performance::factory()->for($format)->create(['date' => now()->addWeek()->toDateString()]);

        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        $titled = Performance::factory()
            ->for($format)
            ->performedBy($team, 'Improgrupp Kolm')
            ->past()
            ->create();
        $untitled = Performance::factory()->for($format)->past()->create();

        $titledPlan = TechnicalPlan::factory()->for($this->user)->for($titled)->submitted()->create();
        $untitledPlan = TechnicalPlan::factory()->for($this->user)->for($untitled)->submitted()->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();

        $labels = collect($response->json('results.0.priorPlans'))->pluck('label', 'token');

        $this->assertSame(
            $titled->startsAt()->format('d.m.Y').' — Improgrupp Kolm',
            $labels[$titledPlan->token],
        );
        // A performance without a title is still labelled by its date alone.
        $this->assertSame($untitled->startsAt()->format('d.m.Y'), $labels[$untitledPlan->token]);
    }

    public function test_a_busy_format_does_not_starve_the_other_formats_of_prior_plans(): void
    {
        // One format with a long history, and one with a single past plan. The
        // prior plans used to be taken from one shared list of the most recent
        // 25, so a format like the first could fill it and leave the second
        // offering nothing to start from.
        $busy = Format::factory()->create(['name' => 'Igaõhtune']);
        $quiet = Format::factory()->create(['name' => 'Harv']);

        Performance::factory()->for($busy)->create(['date' => now()->addWeek()->toDateString()]);
        Performance::factory()->for($quiet)->create(['date' => now()->addWeeks(2)->toDateString()]);

        foreach (range(1, 30) as $index) {
            TechnicalPlan::factory()
                ->for($this->user)
                ->for(Performance::factory()->for($busy)->past()->create())
                ->submitted()
                ->create(['submitted_at' => now()->subDays($index)]);
        }

        $quietPlan = TechnicalPlan::factory()
            ->for($this->user)
            ->for(Performance::factory()->for($quiet)->past()->create())
            ->submitted()
            ->create(['submitted_at' => now()->subYear()]);

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();

        $results = collect($response->json('results'))->keyBy('formatName');

        $this->assertSame(
            [$quietPlan->token],
            array_column($results['Harv']['priorPlans'], 'token'),
        );

        // The busy format is capped rather than listing its whole history.
        $this->assertCount(5, $results['Igaõhtune']['priorPlans']);
    }

    public function test_performances_do_not_surface_plans_of_a_different_format_of_the_same_name(): void
    {
        // Two groups happen to call their format the same thing — they are still
        // two separate formats, and neither may seed the other's plan.
        $upcoming = Performance::factory()
            ->for(Format::factory()->state(['name' => 'Kevadetendus']))
            ->create(['date' => now()->addWeek()->toDateString()]);

        $namesake = Performance::factory()
            ->past()
            ->for(Format::factory()->state(['name' => 'Kevadetendus']))
            ->create();
        TechnicalPlan::factory()->for($this->user)->for($namesake)->submitted()->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $this->assertSame($upcoming->id, $response->json('results.0.id'));
        $this->assertSame([], $response->json('results.0.priorPlans'));
    }

    public function test_performances_surface_the_plans_of_the_users_teams_for_the_same_format(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);
        $teamMate = User::factory()->create(['name' => 'Kadri Kolleeg']);

        // The team's upcoming performance, and its plan for an earlier one — handed
        // in by somebody else in the group, so the user can take it over.
        $format = Format::factory()->create(['team_id' => $team->id, 'name' => 'Talveetendus']);
        $upcoming = Performance::factory()->for($format)->create(['date' => now()->addWeek()->toDateString()]);
        $past = Performance::factory()->for($format)->past()->create();

        $teamPlan = TechnicalPlan::factory()->for($teamMate)->for($past)->submitted()->create();

        // A team-mate's unfinished draft stays theirs alone.
        TechnicalPlan::factory()->for($teamMate)->for($past)->create();

        // Another group's plan for a format of the same name is not the team's.
        TechnicalPlan::factory()->submitted()->create([
            'performance_id' => Performance::factory()
                ->past()
                ->for(Format::factory()->state(['name' => 'Talveetendus']))
                ->create(),
        ]);

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonCount(1, 'results');

        $priorPlans = $response->json('results.0.priorPlans');
        $this->assertCount(1, $priorPlans);
        $this->assertSame($teamPlan->token, $priorPlans[0]['token']);
        // Taking over somebody else's work names them.
        $this->assertSame('Kadri Kolleeg', $priorPlans[0]['author']);
        $this->assertSame($upcoming->id, $response->json('results.0.id'));
    }

    public function test_performances_surface_the_archived_plans_of_a_format_already_played(): void
    {
        // A plan is archived once its night has been played — which is exactly
        // the plan the format's next run is written from, so archiving must not
        // take it out of the picker.
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);
        $teamMate = User::factory()->create(['name' => 'Kadri Kolleeg']);

        $format = Format::factory()->create(['team_id' => $team->id, 'name' => 'Sügisetendus']);
        Performance::factory()->for($format)->create(['date' => now()->addWeek()->toDateString()]);
        $past = Performance::factory()->for($format)->past()->create();

        $ownPlan = TechnicalPlan::factory()->for($this->user)->for($past)->archived()->create();
        $teamPlan = TechnicalPlan::factory()->for($teamMate)->for($past)->archived()->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $this->assertEqualsCanonicalizing(
            [$ownPlan->token, $teamPlan->token],
            array_column($response->json('results.0.priorPlans'), 'token'),
        );
    }

    public function test_a_team_mates_plan_for_the_upcoming_performance_can_be_taken_over(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);
        $teamMate = User::factory()->create();

        $upcoming = Performance::factory()
            ->for(Format::factory()->state(['team_id' => $team->id]))
            ->create(['date' => now()->addWeek()->toDateString()]);
        $teamPlan = TechnicalPlan::factory()->for($teamMate)->for($upcoming)->submitted()->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $this->assertSame(
            [$teamPlan->token],
            array_column($response->json('results.0.priorPlans'), 'token'),
        );
    }

    public function test_lookup_returns_the_authenticated_users_submitted_plans(): void
    {
        $performance = Performance::factory()->for(Format::factory()->state(['name' => 'Esitatud plaan']))->create();
        TechnicalPlan::factory()->for($this->user)->for($performance)->submitted()->create();
        TechnicalPlan::factory()->for($this->user)->create(); // draft — excluded
        TechnicalPlan::factory()->submitted()->create();       // another user — excluded

        $response = $this->postJson(route('technical-plan.lookup'));

        $plan = TechnicalPlan::where('performance_id', $performance->id)->first();

        $response->assertOk();
        $response->assertJsonCount(1, 'results');
        $response->assertJsonFragment(['token' => $plan->token]);

        // Each row is labelled by its format and performance, with the submission date.
        $row = $response->json('results.0');
        $this->assertSame('Esitatud plaan — '.$performance->format->team->name, $row['title']);
        $this->assertSame(
            $performance->startsAt()->format('d.m.Y')
                .' · esitatud '
                .$plan->submitted_at->setTimezone(Performance::venueTimezone())->format('d.m.Y'),
            $row['sub'],
        );
    }

    public function test_a_plan_whose_performance_was_put_aside_is_still_listed_in_lookup(): void
    {
        $plan = TechnicalPlan::factory()->for($this->user)->submitted()->create();
        $plan->performance->delete();

        $response = $this->postJson(route('technical-plan.lookup'));

        $response->assertOk();
        $this->assertSame(__('plans.untitled'), $response->json('results.0.title'));
    }

    public function test_ai_review_requires_configuration(): void
    {
        config()->set('services.anthropic.key', null);

        // The reviewer must never be reached when the AI is not configured.
        $this->mock(TechnicalPlanReviewer::class)->shouldNotReceive('review');

        $response = $this->postJson(route('technical-plan.ai'), $this->validPayload());

        $response->assertUnprocessable();
        $response->assertJsonStructure(['message']);
    }

    public function test_ai_review_sees_a_scenes_sound_file_before_the_plan_is_saved(): void
    {
        Storage::fake('local');
        config()->set('services.anthropic.key', 'test-key');

        $handle = $this->soundHandle();

        // The reviewer is handed an unsaved plan, so the scene's handle is
        // still the staged one — it must survive into the reviewed payload.
        $this->mock(TechnicalPlanReviewer::class)
            ->shouldReceive('review')
            ->once()
            ->andReturnUsing(function (TechnicalPlan $plan) use ($handle): string {
                $scene = (new TechnicalPlanResource($plan))->toArray(request())['scenes'][0];

                $this->assertSame($handle, $scene['sounds'][0]['file']['id']);
                $this->assertSame('muusika.mp3', $scene['sounds'][0]['file']['name']);

                return 'Tagasiside';
            });

        $this->postJson(route('technical-plan.ai'), $this->validPayload([
            'scenes' => [['sounds' => [$this->soundCue($handle, 'muusika.mp3')]]],
        ]))->assertOk();
    }

    public function test_the_frontend_resource_paints_a_full_picture_of_a_saved_plan(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $plan->performance->update(['location' => 'improkeskus']);

        $data = (new TechnicalPlanResource($plan))->toArray(request());

        // Identity and status come straight off the model.
        $this->assertSame($plan->token, $data['token']);
        $this->assertSame($plan->status->value, $data['status']);

        // Meta is drawn from the performance, its format and the format's team.
        $this->assertSame($plan->performance->format->team->name, $data['meta']['performer']);
        $this->assertSame($plan->performance->format->name, $data['meta']['formatName']);
        $this->assertSame($plan->performance->startTime(), $data['meta']['startTime']);
        // The venue is read live off the performance too, so one corrected
        // after the plan was handed in is the one the technician reads.
        $this->assertSame('improkeskus', $data['meta']['location']);

        // The full plan content is present…
        $this->assertArrayHasKey('sound', $data);
        $this->assertArrayHasKey('scenes', $data);
        $this->assertArrayHasKey('equipment', $data);
        $this->assertArrayHasKey('extra', $data);
        // …including the uploaded file handles the wizard rehydrates from.
        $this->assertArrayHasKey('files', $data['extra']);
    }

    public function test_a_plan_names_the_act_on_a_shared_evening(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $this->assertSame('', (new TechnicalPlanResource($plan))->toArray(request())['meta']['title']);

        $plan->performance->update(['title' => 'Märold']);

        $this->assertSame('Märold', (new TechnicalPlanResource($plan->fresh()))->toArray(request())['meta']['title']);
    }

    /**
     * A performer writing a plan is writing it to somebody, so the night's
     * technicians travel with it — read off the performance rather than stored,
     * which is what keeps a re-import after the hand-in from leaving the plan
     * naming last week's answer.
     */
    public function test_a_plan_names_the_technicians_signed_on_for_its_night(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $plan->performance->staff()->attach(
            User::factory()->create(['name' => 'Tiit Tehnik']),
            ['role' => PerformanceStaffRole::Technician->value],
        );

        $data = (new TechnicalPlanResource($plan))->toArray(request());

        $this->assertSame(['Tiit Tehnik'], $data['meta']['technicians']);
    }

    public function test_a_plan_names_every_technician_of_a_night_run_by_two(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        // Attached out of order: every reader lists them the same way round.
        $plan->performance->staff()->attach(
            User::factory()->create(['name' => 'Tiit Tehnik']),
            ['role' => PerformanceStaffRole::Technician->value],
        );
        $plan->performance->staff()->attach(
            User::factory()->create(['name' => 'Anu Abi']),
            ['role' => PerformanceStaffRole::Technician->value],
        );

        $data = (new TechnicalPlanResource($plan))->toArray(request());

        $this->assertSame(['Anu Abi', 'Tiit Tehnik'], $data['meta']['technicians']);
    }

    public function test_a_plan_names_nobody_when_the_nights_other_staff_are_not_technicians(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        $plan->performance->staff()->attach(
            User::factory()->create(['name' => 'Arne Õhtujuht']),
            ['role' => PerformanceStaffRole::Host->value],
        );

        $data = (new TechnicalPlanResource($plan))->toArray(request());

        $this->assertSame([], $data['meta']['technicians']);
    }

    /**
     * The wizard fills its meta from the picker, so a night's technicians have
     * to be on the row — otherwise the plan would only name them once it had
     * been saved and read back.
     */
    public function test_the_performances_endpoint_names_each_nights_technicians(): void
    {
        $performance = Performance::factory()->create();

        $performance->staff()->attach(
            User::factory()->create(['name' => 'Tiit Tehnik']),
            ['role' => PerformanceStaffRole::Technician->value],
        );
        $performance->staff()->attach(
            User::factory()->create(['name' => 'Arne Õhtujuht']),
            ['role' => PerformanceStaffRole::Host->value],
        );

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonPath('results.0.id', $performance->id);
        $response->assertJsonPath('results.0.technicians', ['Tiit Tehnik']);
    }

    public function test_the_performances_endpoint_names_nobody_for_an_unstaffed_night(): void
    {
        $performance = Performance::factory()->create();

        $response = $this->getJson(route('technical-plan.performances'));

        $response->assertOk();
        $response->assertJsonPath('results.0.id', $performance->id);
        $response->assertJsonPath('results.0.technicians', []);
        $response->assertJsonPath('placeholder.technicians', []);
    }

    /**
     * A reminder's link picks the night for the performer, so the wizard it
     * opens has to name that night's technicians as the picker would have.
     */
    public function test_a_reminder_link_names_the_nights_technicians(): void
    {
        $performance = Performance::factory()->create();

        $performance->staff()->attach(
            User::factory()->create(['name' => 'Tiit Tehnik']),
            ['role' => PerformanceStaffRole::Technician->value],
        );

        $this->get(route('technical-plan.index', ['performance' => $performance->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialPerformance.technicians', ['Tiit Tehnik']));
    }

    /**
     * The technician is who the performer is writing to, so the copy that lands
     * in both inboxes has to say who that is.
     */
    public function test_the_submission_mail_names_the_nights_technicians(): void
    {
        $performance = Performance::factory()->create();

        $performance->staff()->attach(
            User::factory()->create(['name' => 'Tiit Tehnik']),
            ['role' => PerformanceStaffRole::Technician->value],
        );

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'meta' => ['performanceId' => $performance->id],
        ]))->assertOk();

        $html = (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->render();

        $this->assertStringContainsString(__('emails.details.technician'), $html);
        $this->assertStringContainsString('Tiit Tehnik', $html);
    }

    /**
     * A night nobody has signed on to yet is told in words rather than stood in
     * with an em dash, which would read as a field the plan forgot to ask.
     */
    public function test_the_submission_mail_says_when_no_technician_is_confirmed_yet(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
        ]))->assertOk();

        $html = (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->render();

        $this->assertStringContainsString(PlanDocument::noTechnician(), $html);
    }

    /**
     * The technical team's letter ends on the way to confirm the plan: a button
     * opening the plan's overview page, where the confirming is one click.
     */
    public function test_the_technical_teams_submission_mail_ends_with_a_confirm_button(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
        ]))->assertOk();

        $plan = TechnicalPlan::first();
        $html = (new TechnicalPlanSubmitted($plan))->toMail(new AnonymousNotifiable)->render();

        $confirm = __('emails.plan_submitted.confirm');

        $this->assertStringContainsString($confirm, $html);
        $this->assertStringContainsString('href="'.route('technical-plan.public', $plan).'"', $html);
        $this->assertGreaterThan(strrpos($html, __('emails.plan_submitted.notes')), strrpos($html, $confirm));
    }

    public function test_the_authors_own_submission_mail_has_no_confirm_button(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
        ]))->assertOk();

        $html = (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->render();

        $this->assertStringNotContainsString(__('emails.plan_submitted.confirm'), $html);
    }

    public function test_an_attachment_can_be_uploaded_and_returns_a_handle(): void
    {
        Storage::fake('local');

        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('plaan.pdf', 120, 'application/pdf'),
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['id', 'name', 'size', 'url', 'downloadUrl']);

        $media = Media::first();
        $this->assertSame(1, PendingUpload::count());
        $this->assertSame('local', $media->disk);
        $this->assertSame(route('attachments.show', $media->uuid), $response->json('url'));
        $this->assertSame(
            route('attachments.show', ['uuid' => $media->uuid, 'download' => 1]),
            $response->json('downloadUrl'),
        );
        Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
    }

    public function test_an_attachment_can_be_streamed_by_uuid_and_is_logged(): void
    {
        Storage::fake('local');

        $handle = $this->uploadHandle();

        // Spying only from here: staging the file logs an entry of its own, and
        // this test is about what streaming it records.
        Log::spy();

        $response = $this->get(route('attachments.show', $handle));

        $response->assertOk();
        $response->assertHeader('content-type', Media::first()->mime_type);
        $response->assertHeader('x-content-type-options', 'nosniff');
        $this->assertStringStartsWith('inline', (string) $response->headers->get('content-disposition'));

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Attachment downloaded'
                && $context['uuid'] === $handle
                && $context['disposition'] === 'inline');
    }

    public function test_an_attachment_can_be_forced_to_download_under_its_original_name(): void
    {
        Storage::fake('local');

        $handle = $this->uploadHandle();
        $media = Media::first();

        $response = $this->get(route('attachments.show', ['uuid' => $handle, 'download' => 1]));

        $response->assertOk();
        $response->assertHeader('content-type', $media->mime_type);
        $response->assertHeader('x-content-type-options', 'nosniff');

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringStartsWith('attachment', $disposition);
        $this->assertStringContainsString($media->file_name, $disposition);
    }

    public function test_streaming_an_unknown_uuid_returns_404(): void
    {
        $this->get(route('attachments.show', 'does-not-exist'))->assertNotFound();
    }

    public function test_uploading_requires_authentication(): void
    {
        Storage::fake('local');

        $this->app['auth']->forgetGuards();

        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('plaan.pdf', 120, 'application/pdf'),
        ]);

        $response->assertUnauthorized();
        $this->assertSame(0, PendingUpload::count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_uploading_a_sound_file_requires_authentication(): void
    {
        Storage::fake('local');

        $this->app['auth']->forgetGuards();

        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('muusika.mp3', 120, 'audio/mpeg'),
            'collection' => TechnicalPlan::SOUND_COLLECTION,
        ]);

        $response->assertUnauthorized();
        $this->assertSame(0, Media::query()->count());
    }

    public function test_discarding_a_staged_upload_requires_authentication(): void
    {
        Storage::fake('local');

        $handle = $this->soundHandle();

        $this->app['auth']->forgetGuards();

        $this->deleteJson(route('attachments.destroy', $handle))->assertUnauthorized();

        // The file is untouched — only its owner's session can discard it.
        $this->assertSame(1, Media::query()->count());
    }

    public function test_a_stored_attachment_stays_readable_without_an_account(): void
    {
        Storage::fake('local');

        // A plan shared by its public link must play its sound for a visitor
        // who has no account, so streaming is deliberately left open.
        $handle = $this->soundHandle();

        $this->app['auth']->forgetGuards();

        $this->get(route('attachments.show', $handle))->assertOk();
    }

    public function test_uploading_a_disallowed_extension_is_rejected(): void
    {
        Storage::fake('local');

        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('script.exe', 10),
        ]);

        $response->assertUnprocessable();
        $this->assertSame(0, PendingUpload::count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_uploading_rejects_a_file_whose_content_mime_is_not_allowed(): void
    {
        Storage::fake('local');

        // Allowed extension (.pdf) but the real content is a PHP script.
        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('invoice.pdf', 10, 'text/x-php'),
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('file');
        $this->assertSame(0, Media::query()->count());
    }

    public function test_uploading_allows_extensions_without_a_known_mime_type(): void
    {
        Storage::fake('local');

        // .qlc (QLC+ lighting file) has no Symfony MIME mapping; the extension
        // allowlist is its guard, so the content check must not reject it.
        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('scene.qlc', 10),
        ]);

        $response->assertOk();
        $this->assertSame(1, Media::query()->count());
    }

    public function test_a_staged_upload_can_be_discarded(): void
    {
        Storage::fake('local');

        $handle = $this->uploadHandle();

        $this->deleteJson(route('attachments.destroy', $handle))->assertOk();

        $this->assertSame(0, PendingUpload::count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_submitting_moves_staged_uploads_onto_the_plan(): void
    {
        Storage::fake('local');

        $handle = $this->uploadHandle();

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'extra' => ['files' => [['id' => $handle, 'name' => 'plaan.pdf', 'size' => 120]]],
        ]));

        $response->assertOk();
        $response->assertJsonCount(1, 'files');

        $plan = TechnicalPlan::first();
        $this->assertCount(1, $plan->getMedia($plan->attachmentsCollection()));
        $this->assertSame(0, PendingUpload::count());
        $this->assertSame(1, Media::query()->count());
    }

    public function test_file_handles_carry_the_streaming_endpoints_wherever_they_are_serialised(): void
    {
        Storage::fake('local');

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'extra' => ['files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]]],
        ]));

        $handle = $response->json('files.0');

        $this->assertSame('plaan.pdf', $handle['name']);
        $this->assertSame(route('attachments.show', $handle['id']), $handle['url']);
        $this->assertSame(
            route('attachments.show', ['uuid' => $handle['id'], 'download' => 1]),
            $handle['downloadUrl'],
        );

        // Re-opening the plan hands back exactly the same handle.
        $fetched = $this->getJson(route('technical-plan.show', $response->json('token')))->json('extra.files.0');
        $this->assertSame($handle, $fetched);
    }

    public function test_resubmitting_without_a_file_detaches_it(): void
    {
        Storage::fake('local');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'extra' => ['files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]]],
        ]))->json('token');

        $this->assertSame(1, Media::query()->count());

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'extra' => ['files' => []],
        ]))->assertOk();

        $this->assertCount(0, TechnicalPlan::first()->getMedia((new TechnicalPlan)->attachmentsCollection()));
        $this->assertSame(0, Media::query()->count());
    }

    public function test_unknown_file_handles_are_ignored_on_submit(): void
    {
        Storage::fake('local');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'extra' => ['files' => [['id' => 'does-not-exist', 'name' => 'ghost.pdf', 'size' => 10]]],
        ]))->assertOk();

        $this->assertCount(0, TechnicalPlan::first()->getMedia((new TechnicalPlan)->attachmentsCollection()));
    }

    public function test_copying_a_plan_duplicates_its_attachments_on_disk(): void
    {
        Storage::fake('local');

        // A submitted plan that owns one attachment.
        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'extra' => ['files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]]],
        ]))->json('token');

        $source = TechnicalPlan::where('token', $token)->first();
        $sourceMedia = $source->getMedia($source->attachmentsCollection())->first();

        $response = $this->postJson(route('technical-plan.copy', $source));

        $response->assertOk();
        $files = $response->json('extra.files');
        $this->assertCount(1, $files);

        // A fresh handle, staged on a PendingUpload, pointing at a distinct file.
        $this->assertNotSame((string) $sourceMedia->uuid, $files[0]['id']);
        $this->assertSame('plaan.pdf', $files[0]['name']);

        $copyMedia = Media::where('uuid', $files[0]['id'])->first();
        $this->assertInstanceOf(PendingUpload::class, $copyMedia->model);

        // Two independent files now exist on disk; the source keeps its own.
        $this->assertSame(2, Media::count());
        $this->assertNotSame($sourceMedia->getPathRelativeToRoot(), $copyMedia->getPathRelativeToRoot());
        Storage::disk('local')->assertExists($sourceMedia->getPathRelativeToRoot());
        Storage::disk('local')->assertExists($copyMedia->getPathRelativeToRoot());
    }

    public function test_a_copied_plans_attachments_move_onto_the_new_plan_on_submit(): void
    {
        Storage::fake('local');

        $sourceToken = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'extra' => ['files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]]],
        ]))->json('token');

        $source = TechnicalPlan::where('token', $sourceToken)->first();

        // Duplicate the attachments to staging, as the wizard does when copying.
        $files = $this->postJson(route('technical-plan.copy', $source))->json('extra.files');

        // Submit a brand-new plan carrying the copied handles.
        $newToken = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'extra' => ['files' => $files],
        ]))->json('token');

        $this->assertNotSame($sourceToken, $newToken);

        $new = TechnicalPlan::where('token', $newToken)->first();
        $this->assertCount(1, $new->getMedia($new->attachmentsCollection()));
        // The source is untouched and still owns its own file.
        $this->assertCount(1, $source->refresh()->getMedia($source->attachmentsCollection()));
        // Two plans, two files, and no staging holders left behind.
        $this->assertSame(2, Media::count());
        $this->assertSame(0, PendingUpload::count());
    }

    public function test_copying_another_users_plan_by_its_key_is_allowed(): void
    {
        // The key is what the share link hands out, and the link opens the
        // whole plan without an account: copying it shows nothing more.
        $other = TechnicalPlan::factory()->submitted()->create();

        $this->postJson(route('technical-plan.copy', $other))->assertOk();
    }

    public function test_copying_a_plan_requires_a_login(): void
    {
        $plan = TechnicalPlan::factory()->submitted()->create();

        auth()->logout();

        $this->postJson(route('technical-plan.copy', $plan))->assertUnauthorized();
    }

    public function test_copying_a_handed_in_plan_of_the_users_team_is_allowed(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        $performance = Performance::factory()->for(Format::factory()->state(['team_id' => $team->id]))->create();
        $plan = TechnicalPlan::factory()->for($performance)->submitted()->create();

        $this->postJson(route('technical-plan.copy', $plan))->assertOk();
    }

    public function test_copying_an_archived_plan_of_the_users_team_is_allowed(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        $performance = Performance::factory()->for(Format::factory()->state(['team_id' => $team->id]))->past()->create();
        $plan = TechnicalPlan::factory()->for($performance)->archived()->create();

        $this->postJson(route('technical-plan.copy', $plan))->assertOk();

        // A stranger's archived plan opens by its key like any other.
        $strangersPlan = TechnicalPlan::factory()->archived()->create();

        $this->postJson(route('technical-plan.copy', $strangersPlan))->assertOk();
    }

    public function test_copying_a_handed_in_plan_of_a_slot_the_users_team_plays_is_allowed(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        // Somebody else's evening, with one slot played by the user's group.
        $slot = Performance::factory()->performedBy($team, 'Märtu10')->create();
        $plan = TechnicalPlan::factory()->for($slot)->submitted()->create();

        $this->postJson(route('technical-plan.copy', $plan))->assertOk();

        // So is the plan of another act that evening, held by its key.
        $othersSlot = Performance::factory()->for($slot->format)->create();
        $othersPlan = TechnicalPlan::factory()->for($othersSlot)->submitted()->create();

        $this->postJson(route('technical-plan.copy', $othersPlan))->assertOk();
    }

    public function test_copying_a_draft_is_allowed(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        $performance = Performance::factory()->for(Format::factory()->state(['team_id' => $team->id]))->create();
        $draft = TechnicalPlan::factory()->for($performance)->create();

        $this->postJson(route('technical-plan.copy', $draft))->assertOk();
    }

    public function test_a_new_plan_records_the_plan_it_was_copied_from(): void
    {
        $source = TechnicalPlan::factory()->submitted()->create();

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'copiedFrom' => $source->token,
        ]))->assertOk()->json('token');

        $copy = TechnicalPlan::where('token', $token)->first();
        $this->assertTrue($copy->copiedFrom->is($source));
        // The plan copied from is left as it was.
        $this->assertNull($source->refresh()->copied_from_plan_id);
    }

    public function test_a_plan_started_blank_records_no_source(): void
    {
        $token = $this->postJson(route('technical-plan.store'), $this->validPayload())
            ->assertOk()
            ->json('token');

        $this->assertNull(TechnicalPlan::where('token', $token)->value('copied_from_plan_id'));
    }

    public function test_the_source_of_a_copy_is_never_rewritten_by_later_saves(): void
    {
        $source = TechnicalPlan::factory()->submitted()->create();
        $other = TechnicalPlan::factory()->submitted()->create();

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'copiedFrom' => $source->token,
        ]))->json('token');

        // A later save naming another source, onto another night.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'copiedFrom' => $other->token,
            'meta' => ['performanceId' => Performance::factory()->create()->id],
        ]))->assertOk();

        // And one naming none at all.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'copiedFrom' => null,
        ]))->assertOk();

        $this->assertSame($source->id, TechnicalPlan::where('token', $token)->value('copied_from_plan_id'));
    }

    public function test_a_copy_whose_source_is_gone_still_saves(): void
    {
        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'copiedFrom' => 'R10-2026-NOSUCHPLAN00',
        ]))->assertOk()->json('token');

        $this->assertNull(TechnicalPlan::where('token', $token)->value('copied_from_plan_id'));
    }

    public function test_deleting_the_source_keeps_the_copy(): void
    {
        $source = TechnicalPlan::factory()->submitted()->create();

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'copiedFrom' => $source->token,
        ]))->json('token');

        $source->delete();

        $copy = TechnicalPlan::where('token', $token)->first();
        $this->assertNotNull($copy);
        $this->assertNull($copy->copied_from_plan_id);
    }

    public function test_a_scene_sound_file_can_be_uploaded_and_moves_onto_the_plan(): void
    {
        Storage::fake('local');

        $handle = $this->soundHandle();

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [
                ['sounds' => [$this->soundCue($handle, 'muusika.mp3')]],
            ],
        ]));

        $response->assertOk();

        $plan = TechnicalPlan::first();
        $sound = $plan->getMedia(TechnicalPlan::SOUND_COLLECTION);

        // The file lives in the plan's own `sound` collection, apart from the
        // plan's general attachments.
        $this->assertCount(1, $sound);
        $this->assertCount(0, $plan->attachments());
        $this->assertSame('muusika.mp3', $sound->first()->file_name);
        $this->assertSame(0, PendingUpload::count());

        // Moving the file re-keys it, so the scene now carries the new handle…
        $stored = $plan->scenes[0]['sounds'][0]['file'];
        $this->assertSame((string) $sound->first()->uuid, $stored['id']);
        $this->assertSame('muusika.mp3', $stored['name']);

        // …and the client is handed that same handle back, with its links.
        $returned = $response->json('scenes.0.sounds.0.file');
        $this->assertSame($stored['id'], $returned['id']);
        $this->assertSame(route('attachments.show', $stored['id']), $returned['url']);
        $this->assertSame(
            route('attachments.show', ['uuid' => $stored['id'], 'download' => 1]),
            $returned['downloadUrl'],
        );
    }

    public function test_a_scene_keeps_its_sound_file_when_the_plan_is_saved_again(): void
    {
        Storage::fake('local');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->json('token');

        $handle = TechnicalPlan::first()->scenes[0]['sounds'][0]['file']['id'];

        // The wizard re-submits the handle it got back; the file must survive.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'submit' => true,
            'scenes' => [['sounds' => [$this->soundCue($handle)]]],
        ]))->assertOk();

        $plan = TechnicalPlan::first();
        $this->assertCount(1, $plan->getMedia(TechnicalPlan::SOUND_COLLECTION));
        $this->assertSame($handle, $plan->scenes[0]['sounds'][0]['file']['id']);
        $this->assertSame(1, Media::count());
    }

    public function test_dropping_a_scenes_sound_file_deletes_it(): void
    {
        Storage::fake('local');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->json('token');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'scenes' => [['sounds' => []]],
        ]))->assertOk();

        $plan = TechnicalPlan::first();
        $this->assertCount(0, $plan->getMedia(TechnicalPlan::SOUND_COLLECTION));
        $this->assertSame([], $plan->scenes[0]['sounds']);
        $this->assertSame(0, Media::count());
    }

    public function test_an_unknown_scene_sound_handle_leaves_the_scene_without_a_file(): void
    {
        Storage::fake('local');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [$this->soundCue('does-not-exist', 'ghost.mp3')]]],
        ]))->assertOk();

        $plan = TechnicalPlan::first();
        $this->assertCount(0, $plan->getMedia(TechnicalPlan::SOUND_COLLECTION));
        $this->assertSame([], $plan->scenes[0]['sounds']);
    }

    public function test_one_sound_cannot_be_both_a_link_and_a_file(): void
    {
        Storage::fake('local');

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [[
                'id' => 'heli-1',
                'url' => 'https://example.com/muusika.mp3',
                'file' => ['id' => $this->soundHandle()],
            ]]]],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('scenes.0.sounds.0', $response->json('errors'));
        $this->assertSame(0, TechnicalPlan::count());
    }

    /**
     * A cue's link is rendered as an `href` in the mail, on the printout and in
     * the technician's view, so a scheme that is not the web is somebody else's
     * code waiting for a reader who only opened a plan.
     */
    public function test_a_sound_link_must_be_a_web_address(): void
    {
        foreach (['javascript:alert(1)', 'data:audio/mp3;base64,AAAA', 'ftp://example.com/lugu.mp3', 'lihtsalt teksti'] as $link) {
            $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
                'scenes' => [['sounds' => [['id' => 'heli-1', 'url' => $link, 'file' => null]]]],
            ]));

            $response->assertUnprocessable();
            $this->assertArrayHasKey('scenes.0.sounds.0.url', $response->json('errors'), $link);
        }

        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_a_sound_link_may_be_an_ordinary_http_address(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [['id' => 'heli-1', 'url' => 'https://example.com/lugu.mp3', 'file' => null]]]],
        ]))->assertOk();

        $this->assertSame(
            'https://example.com/lugu.mp3',
            TechnicalPlan::first()->scenes[0]['sounds'][0]['url'],
        );
    }

    public function test_a_sound_must_be_either_a_link_or_a_file(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [['id' => 'heli-1', 'url' => '', 'file' => null]]]],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('scenes.0.sounds.0', $response->json('errors'));
        $this->assertSame(0, TechnicalPlan::count());
    }

    public function test_a_scene_carries_several_sounds_in_the_order_they_are_played(): void
    {
        Storage::fake('local');

        $entry = $this->soundHandle('sisse.mp3');
        $exit = $this->soundHandle('valja.mp3');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [
                $this->soundCue($entry, 'sisse.mp3'),
                ['id' => 'heli-2', 'url' => 'https://example.com/vahepeal.ogg', 'file' => null],
                $this->soundCue($exit, 'valja.mp3', 'heli-3'),
            ]]],
        ]))->json('token');

        $plan = TechnicalPlan::first();
        $sounds = $plan->scenes[0]['sounds'];

        $this->assertCount(3, $sounds);
        $this->assertCount(2, $plan->getMedia(TechnicalPlan::SOUND_COLLECTION));

        // The order is the order they play in, and the link sits between the
        // two files exactly where it was put.
        $this->assertSame('sisse.mp3', $sounds[0]['file']['name']);
        $this->assertSame('https://example.com/vahepeal.ogg', $sounds[1]['url']);
        $this->assertNull($sounds[1]['file']);
        $this->assertSame('valja.mp3', $sounds[2]['file']['name']);

        // Re-submitting the handles the client got back keeps every file.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'scenes' => [['sounds' => array_map(
                fn (array $sound, int $index): array => [
                    'id' => 'heli-'.($index + 1),
                    'url' => $sound['url'],
                    'file' => $sound['file'] ? ['id' => $sound['file']['id']] : null,
                ],
                $sounds,
                array_keys($sounds),
            )]],
        ]))->assertOk();

        $this->assertCount(3, TechnicalPlan::first()->scenes[0]['sounds']);
        $this->assertSame(2, Media::count());
    }

    public function test_two_scenes_may_share_one_sound_file(): void
    {
        Storage::fake('local');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->json('token');

        $handle = TechnicalPlan::first()->scenes[0]['sounds'][0]['file']['id'];

        // The same stored file named by two scenes — what picking a sound the
        // plan already has does.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'scenes' => [
                ['sounds' => [$this->soundCue($handle)]],
                ['sounds' => [$this->soundCue($handle)]],
            ],
        ]))->assertOk();

        $plan = TechnicalPlan::first();

        $this->assertSame(1, Media::count());
        $this->assertSame($handle, $plan->scenes[0]['sounds'][0]['file']['id']);
        $this->assertSame($handle, $plan->scenes[1]['sounds'][0]['file']['id']);

        // One scene letting go of it leaves the other's cue playing.
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'scenes' => [
                ['sounds' => []],
                ['sounds' => [$this->soundCue($handle)]],
            ],
        ]))->assertOk();

        $plan = TechnicalPlan::first();

        $this->assertSame(1, Media::count());
        $this->assertSame([], $plan->scenes[0]['sounds']);
        $this->assertSame($handle, $plan->scenes[1]['sounds'][0]['file']['id']);
    }

    public function test_a_sound_upload_only_accepts_sound_file_types(): void
    {
        Storage::fake('local');

        // A PDF is fine as a general attachment…
        $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('plaan.pdf', 120, 'application/pdf'),
        ])->assertOk();

        // …but not as a scene's sound file.
        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('plaan.pdf', 120, 'application/pdf'),
            'collection' => TechnicalPlan::SOUND_COLLECTION,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('file');
        $this->assertSame(1, Media::count());
    }

    public function test_a_non_audio_upload_cannot_be_passed_off_as_a_scene_sound_file(): void
    {
        Storage::fake('local');

        // Uploaded as a plain attachment (no `collection`), so the upload
        // endpoint's audio allowlist never applied to it.
        $handle = $this->uploadHandle();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => [$this->soundCue($handle, 'plaan.pdf')]]],
        ]))->assertOk();

        $plan = TechnicalPlan::first();

        // The handle is refused on the stored file's own type: nothing lands in
        // the sound collection and the scene is left without the cue.
        $this->assertCount(0, $plan->getMedia(TechnicalPlan::SOUND_COLLECTION));
        $this->assertSame([], $plan->scenes[0]['sounds']);
    }

    public function test_a_sound_upload_rejects_an_unknown_collection(): void
    {
        Storage::fake('local');

        $response = $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create('muusika.mp3', 120, 'audio/mpeg'),
            'collection' => 'technical-plan',
        ]);

        $response->assertUnprocessable();
        $this->assertSame(0, Media::count());
    }

    public function test_the_reusable_sound_listing_offers_the_users_other_plans(): void
    {
        Storage::fake('local');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle('tunnus.mp3'))]]],
        ]))->json('token');

        $sounds = $this->getJson(route('technical-plan.sounds'))->assertOk()->json('results');

        $this->assertCount(1, $sounds);
        $this->assertSame('tunnus.mp3', $sounds[0]['name']);
        $this->assertSame($token, $sounds[0]['planToken']);

        // The plan being written is left out: the wizard is already holding
        // its own cues and offers them without asking.
        $this->assertSame(
            [],
            $this->getJson(route('technical-plan.sounds', ['exclude' => $token]))->json('results'),
        );
    }

    public function test_the_reusable_sound_listing_hides_other_peoples_plans(): void
    {
        Storage::fake('local');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->assertOk();

        $this->actingAs(User::factory()->create());

        $this->assertSame([], $this->getJson(route('technical-plan.sounds'))->json('results'));
    }

    public function test_reusing_a_sound_stages_a_copy_for_the_new_plan(): void
    {
        Storage::fake('local');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->assertOk();

        $source = TechnicalPlan::first();
        $sourceMedia = $source->getMedia(TechnicalPlan::SOUND_COLLECTION)->first();

        $copied = $this->postJson(route('technical-plan.sounds.reuse', $sourceMedia->uuid))
            ->assertOk()
            ->json();

        // A staged copy under a fresh handle — the plan it came from is left
        // exactly as it was.
        $this->assertNotSame((string) $sourceMedia->uuid, $copied['id']);
        $this->assertSame('muusika.mp3', $copied['name']);
        $this->assertInstanceOf(PendingUpload::class, Media::where('uuid', $copied['id'])->first()->model);
        $this->assertCount(1, $source->refresh()->getMedia(TechnicalPlan::SOUND_COLLECTION));
    }

    public function test_a_sound_cannot_be_reused_from_a_plan_the_user_may_not_open(): void
    {
        Storage::fake('local');

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->assertOk();

        $uuid = TechnicalPlan::first()->getMedia(TechnicalPlan::SOUND_COLLECTION)->first()->uuid;

        $this->actingAs(User::factory()->create());

        $this->postJson(route('technical-plan.sounds.reuse', $uuid))->assertForbidden();
        $this->assertSame(0, PendingUpload::count());
    }

    public function test_only_a_stored_scene_sound_can_be_reused(): void
    {
        Storage::fake('local');

        // A plain attachment is not a scene's cue, whoever it belongs to.
        $handle = $this->uploadHandle();

        $this->postJson(route('technical-plan.sounds.reuse', $handle))->assertNotFound();
        $this->postJson(route('technical-plan.sounds.reuse', 'does-not-exist'))->assertNotFound();
    }

    public function test_copying_a_plan_duplicates_its_scene_sound_files(): void
    {
        Storage::fake('local');

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [['sounds' => [$this->soundCue($this->soundHandle())]]],
        ]))->json('token');

        $source = TechnicalPlan::where('token', $token)->first();
        $sourceMedia = $source->getMedia(TechnicalPlan::SOUND_COLLECTION)->first();

        $copied = $this->postJson(route('technical-plan.copy', $source))->json('scenes.0.sounds.0.file');

        // A fresh handle on a staged copy — the source keeps its own file.
        $this->assertNotSame((string) $sourceMedia->uuid, $copied['id']);
        $this->assertSame('muusika.mp3', $copied['name']);
        $this->assertInstanceOf(PendingUpload::class, Media::where('uuid', $copied['id'])->first()->model);

        // Submitting the copy moves the duplicate onto the new plan.
        $newToken = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [['sounds' => [['id' => 'heli-1', 'url' => '', 'file' => $copied]]]],
        ]))->json('token');

        $new = TechnicalPlan::where('token', $newToken)->first();
        $this->assertCount(1, $new->getMedia(TechnicalPlan::SOUND_COLLECTION));
        $this->assertCount(1, $source->refresh()->getMedia(TechnicalPlan::SOUND_COLLECTION));
        $this->assertSame(2, Media::count());
        $this->assertSame(0, PendingUpload::count());
    }

    public function test_the_wizard_config_lists_the_sound_extensions(): void
    {
        $response = $this->get(route('technical-plan.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('TechnicalPlan')
            ->where('config.soundExtensions', ['mp3', 'wav', 'ogg'])
            ->etc());

        // Sound files are a subset of what may be uploaded in general.
        $config = $response->viewData('page')['props']['config'];
        $this->assertEmpty(array_diff($config['soundExtensions'], $config['allowedExtensions']));
    }

    /**
     * The wizard stops the performer at the same limits the rules would, which
     * only holds while it is told what they are rather than repeating them.
     */
    public function test_the_wizard_config_carries_the_scene_sound_limits(): void
    {
        $config = $this->get(route('technical-plan.index'))->viewData('page')['props']['config'];

        $this->assertSame(StoreTechnicalPlanRequest::MAX_SOUNDS_PER_SCENE, $config['maxSoundsPerScene']);
        $this->assertSame(StoreTechnicalPlanRequest::MAX_SOUND_URL_LENGTH, $config['maxSoundUrlLength']);
        $this->assertSame(StoreTechnicalPlanRequest::MAX_INTERMISSION_MINUTES, $config['maxIntermissionMinutes']);
        $this->assertSame(StoreTechnicalPlanRequest::MAX_ACT_MINUTES, $config['maxActMinutes']);
    }

    /**
     * The break between two halves of the show is stored as a scene entry
     * carrying its length, so it keeps its place in the running order.
     */
    public function test_a_plan_can_carry_an_interval_between_its_scenes(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Esimene pool', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
                ['id' => 'vaheaeg-1', 'name' => '', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => '', 'intermission' => 15, 'actMinutes' => 25],
                ['id' => 'stseen-2', 'name' => 'Teine pool', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
            ],
        ]));

        $response->assertOk();

        $scenes = TechnicalPlan::first()->scenes;

        $this->assertCount(3, $scenes);
        $this->assertSame(15, $scenes[1]['intermission']);
        $this->assertSame(25, $scenes[1]['actMinutes']);

        // Read back for the wizard, an ordinary scene reports no interval at
        // all rather than a length of nothing.
        $this->assertSame(15, $response->json('scenes.1.intermission'));
        $this->assertSame(25, $response->json('scenes.1.actMinutes'));
        $this->assertNull($response->json('scenes.0.intermission'));
        $this->assertNull($response->json('scenes.0.actMinutes'));
    }

    /**
     * The whole point of naming the parts: the technician is handed the
     * evening's shape rather than counting it out at the desk.
     */
    public function test_the_submission_mail_shows_how_long_each_part_of_the_show_runs(): void
    {
        $performance = Performance::factory()->create(['duration' => 90]);

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'meta' => ['performanceId' => $performance->id],
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Esimene pool', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
                ['id' => 'vaheaeg-1', 'name' => '', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => '', 'intermission' => 15, 'actMinutes' => 40],
                ['id' => 'stseen-2', 'name' => 'Teine pool', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
            ],
        ]))->assertOk();

        $html = (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->render();

        $this->assertStringContainsString(__('plans.document.act_with_minutes', ['num' => 1, 'minutes' => 40]), $html);
        $this->assertStringContainsString(__('plans.document.intermission', ['minutes' => 15]), $html);
        // What is left of the ninety minutes once the break and the first part
        // are taken off — the closing part is never named, only worked out.
        $this->assertStringContainsString(__('plans.document.act_with_minutes', ['num' => 2, 'minutes' => 35]), $html);
    }

    /**
     * A scene's description is read with its name, before the light and sound
     * it asks for.
     */
    public function test_the_submission_mail_shows_the_scene_description_after_its_name(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Lavale tulek', 'light' => 'Soe üldvalgus', 'sounds' => [], 'sound' => 'Fade sisse', 'notes' => 'Kõik laval'],
            ],
        ]))->assertOk();

        $html = (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->render();

        $this->assertStringNotContainsString('Märkmed', $html);
        $this->assertSeeInOrderInHtml(array_map(
            fn (string $column): string => __("emails.plan_submitted.columns.{$column}"),
            ['name', 'notes', 'light', 'sound'],
        ), $html);
        $this->assertSeeInOrderInHtml(['Lavale tulek', 'Kõik laval', 'Soe üldvalgus', 'Fade sisse'], $html);
    }

    /**
     * @param  list<string>  $needles
     */
    private function assertSeeInOrderInHtml(array $needles, string $html): void
    {
        $offset = 0;

        foreach ($needles as $needle) {
            $position = strpos($html, $needle, $offset);
            $this->assertNotFalse($position, "'{$needle}' is missing or out of order.");
            $offset = $position + strlen($needle);
        }
    }

    public function test_a_part_of_the_show_is_held_to_a_length_the_house_could_play(): void
    {
        foreach ([0, -5, StoreTechnicalPlanRequest::MAX_ACT_MINUTES + 1, 'pikk'] as $minutes) {
            $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
                'scenes' => [
                    ['id' => 'stseen-1', 'name' => 'Stseen', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
                    ['id' => 'vaheaeg-1', 'name' => '', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => '', 'intermission' => 15, 'actMinutes' => $minutes],
                ],
            ]));

            $response->assertUnprocessable();
            $this->assertArrayHasKey('scenes.1.actMinutes', $response->json('errors'), 'for '.var_export($minutes, true));
        }
    }

    /**
     * A plan stored before intervals existed carries no such key, and must
     * still read back as a plan made entirely of scenes.
     */
    public function test_a_scene_stored_without_an_interval_key_reports_none(): void
    {
        $plan = TechnicalPlan::factory()->create([
            'scenes' => [['id' => 'stseen-1', 'name' => 'Avastseen']],
        ]);

        $scene = (new TechnicalPlanResource($plan))->toArray(request())['scenes'][0];

        $this->assertNull($scene['intermission']);
        $this->assertNull($scene['actMinutes']);
    }

    public function test_an_interval_is_held_to_a_length_the_house_could_play(): void
    {
        foreach ([0, -5, StoreTechnicalPlanRequest::MAX_INTERMISSION_MINUTES + 1, 'pikk'] as $minutes) {
            $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
                'scenes' => [
                    ['id' => 'stseen-1', 'name' => 'Stseen', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
                    ['id' => 'vaheaeg-1', 'name' => '', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => '', 'intermission' => $minutes],
                ],
            ]));

            $response->assertUnprocessable();
            $this->assertArrayHasKey('scenes.1.intermission', $response->json('errors'), 'for '.var_export($minutes, true));
        }
    }

    /**
     * The technician reads the plan out of the mail, so the break between the
     * halves has to reach it as its own line across the scenes table.
     */
    public function test_the_submission_mail_shows_the_interval_between_the_halves(): void
    {
        $performance = Performance::factory()->create();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'meta' => ['performanceId' => $performance->id],
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Esimene pool', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
                ['id' => 'vaheaeg-1', 'name' => '', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => '', 'intermission' => 15],
                ['id' => 'stseen-2', 'name' => 'Teine pool', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => ''],
            ],
        ]))->assertOk();

        $html = (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->render();

        $this->assertStringContainsString(__('plans.document.intermission', ['minutes' => 15]), $html);
        $this->assertStringContainsString('colspan="5"', $html);
    }

    /**
     * `scenes.min:1` counts entries, and an interval is one of them — a plan
     * made only of breaks describes no show at all.
     */
    public function test_a_plan_of_nothing_but_intervals_is_refused(): void
    {
        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [
                ['id' => 'vaheaeg-1', 'name' => '', 'light' => '', 'sounds' => [], 'sound' => '', 'notes' => '', 'intermission' => 15],
            ],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('scenes', $response->json('errors'));
    }

    /**
     * The halls that cannot take smoke are the house's to name, so the wizard
     * is handed them rather than knowing them.
     */
    public function test_the_wizard_config_names_the_venues_where_smoke_is_not_possible(): void
    {
        config()->set('technical_plan.smoke_not_possible', ['improkeskus', 'saal']);

        $config = $this->get(route('technical-plan.index'))->viewData('page')['props']['config'];

        $this->assertSame(['improkeskus', 'saal'], $config['smokeNotPossible']);
    }

    public function test_the_wizard_config_names_improkeskus_as_smoke_free_by_default(): void
    {
        $config = $this->get(route('technical-plan.index'))->viewData('page')['props']['config'];

        $this->assertContains('improkeskus', $config['smokeNotPossible']);
    }

    /**
     * The venue rule is matched case-insensitively anywhere in the free-text
     * location, and a night placed nowhere keeps the choice.
     */
    public function test_the_smoke_rule_is_read_off_the_venue_name(): void
    {
        config()->set('technical_plan.smoke_not_possible', ['improkeskus']);

        $this->assertFalse(Performance::locationAllowsSmoke('improkeskus'));
        $this->assertFalse(Performance::locationAllowsSmoke('Tartu Improkeskus'));
        $this->assertFalse(Performance::locationAllowsSmoke('improkeskuse BB'));
        $this->assertTrue(Performance::locationAllowsSmoke('Vanemuine'));
        $this->assertTrue(Performance::locationAllowsSmoke(''));
        $this->assertTrue(Performance::locationAllowsSmoke(null));
    }

    public function test_a_plan_for_a_hall_that_cannot_take_smoke_is_stored_as_no_smoke(): void
    {
        $performance = Performance::factory()->playedAt('improkeskuse BB')->create();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => $performance->id],
            'equipment' => ['smoke' => 'yes'],
        ]))->assertOk();

        $this->assertSame('no', TechnicalPlan::sole()->equipment['smoke']);
    }

    public function test_a_plan_for_a_hall_that_takes_smoke_keeps_its_answer(): void
    {
        $performance = Performance::factory()->playedAt('Vanemuine')->create();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'meta' => ['performanceId' => $performance->id],
            'equipment' => ['smoke' => 'yes'],
        ]))->assertOk();

        $this->assertSame('yes', TechnicalPlan::sole()->equipment['smoke']);
    }

    /**
     * A plan stored with "yes" before the rule existed, or whose night has
     * since moved into such a hall, still reads "no" to everything built from
     * the resource: the AI reviewer, the mail and the wizard.
     */
    public function test_a_stored_yes_reads_as_no_smoke_at_a_hall_that_cannot_take_it(): void
    {
        $plan = TechnicalPlan::factory()->submitted()
            ->for(Performance::factory()->playedAt('improkeskus'))
            ->create();

        $this->assertSame('yes', $plan->equipment['smoke']);

        $resolved = TechnicalPlanResource::make($plan)->resolve();

        $this->assertSame('no', $resolved['equipment']['smoke']);
        $this->assertSame(__('plans.document.smoke_no'), PlanDocument::make($resolved)->resolve()['smokeSummary']);
    }

    public function test_a_stored_yes_stays_yes_at_a_hall_that_takes_smoke(): void
    {
        $plan = TechnicalPlan::factory()->submitted()
            ->for(Performance::factory()->playedAt('Vanemuine'))
            ->create();

        $this->assertSame('yes', TechnicalPlanResource::make($plan)->resolve()['equipment']['smoke']);
    }

    public function test_a_scene_refuses_more_sounds_than_the_wizard_offers(): void
    {
        $sounds = [];

        foreach (range(1, StoreTechnicalPlanRequest::MAX_SOUNDS_PER_SCENE + 1) as $position) {
            $sounds[] = ['id' => 'heli-'.$position, 'url' => 'https://example.com/'.$position.'.mp3', 'file' => null];
        }

        $response = $this->postJson(route('technical-plan.store'), $this->validPayload([
            'scenes' => [['sounds' => $sounds]],
        ]));

        $response->assertUnprocessable();
        $this->assertArrayHasKey('scenes.0.sounds', $response->json('errors'));
    }

    public function test_submitting_mails_the_plan_to_its_author_and_the_technical_team(): void
    {
        Notification::fake();
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))->assertOk();

        $plan = TechnicalPlan::first();

        Notification::assertSentTo(
            $this->user,
            fn (TechnicalPlanSubmitted $notification): bool => $notification->plan->is($plan),
        );

        Notification::assertSentOnDemand(
            TechnicalPlanSubmitted::class,
            fn (TechnicalPlanSubmitted $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'tehnikud@ruutu10.ee'
                && $notification->plan->is($plan),
        );

        Notification::assertCount(2);
    }

    public function test_saving_a_draft_mails_no_one(): void
    {
        Notification::fake();

        $this->postJson(route('technical-plan.store'), $this->validPayload())->assertOk();

        Notification::assertNothingSent();
    }

    public function test_an_author_who_is_the_technical_team_is_mailed_once(): void
    {
        Notification::fake();
        config(['technical_plan.tech_email' => $this->user->email]);

        $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))->assertOk();

        Notification::assertSentTimes(TechnicalPlanSubmitted::class, 1);
        Notification::assertSentTo($this->user, TechnicalPlanSubmitted::class);
    }

    /**
     * The plan is written on the performers' behalf, so they get a copy of the
     * author's letter — blindly, and nobody else on the card does.
     */
    public function test_submitting_blind_copies_the_nights_performers_on_the_authors_letter(): void
    {
        Notification::fake();
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $performance = $this->defaultPerformance();
        $performance->staff()->attach(User::factory()->create(['name' => 'Peeter', 'email' => 'peeter@naide.ee']), ['role' => PerformanceStaffRole::Performer->value]);
        $performance->staff()->attach(User::factory()->create(['name' => 'Anna', 'email' => 'anna@naide.ee']), ['role' => PerformanceStaffRole::Performer->value]);
        $performance->staff()->attach(User::factory()->create(['email' => 'juht@naide.ee']), ['role' => PerformanceStaffRole::Host->value]);
        $performance->staff()->attach(User::factory()->create(['email' => 'tiit@naide.ee']), ['role' => PerformanceStaffRole::Technician->value]);
        // The author plays too, and is already written to openly.
        $performance->staff()->attach($this->user, ['role' => PerformanceStaffRole::Performer->value]);

        $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))->assertOk();

        Notification::assertSentTo(
            $this->user,
            fn (TechnicalPlanSubmitted $notification): bool => $notification->blindCopies === ['anna@naide.ee', 'peeter@naide.ee'],
        );

        Notification::assertSentOnDemand(
            TechnicalPlanSubmitted::class,
            fn (TechnicalPlanSubmitted $notification): bool => $notification->blindCopies === [],
        );

        Notification::assertCount(2);
    }

    public function test_the_submission_mail_carries_its_blind_copies(): void
    {
        $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))->assertOk();

        $mail = (new TechnicalPlanSubmitted(TechnicalPlan::first(), ['anna@naide.ee']))->toMail($this->user);

        $this->assertSame([['anna@naide.ee', null]], $mail->bcc);
    }

    public function test_submitting_for_a_night_with_no_performers_blind_copies_no_one(): void
    {
        Notification::fake();

        $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))->assertOk();

        Notification::assertSentTo(
            $this->user,
            fn (TechnicalPlanSubmitted $notification): bool => $notification->blindCopies === [],
        );
        $this->assertSame([], (new TechnicalPlanSubmitted(TechnicalPlan::first()))->toMail($this->user)->bcc);
    }

    public function test_resubmitting_a_submitted_plan_mails_no_one_again(): void
    {
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))
            ->json('token');

        Notification::fake();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'submit' => true,
            'extra' => ['notes' => 'Parandatud lõpustseen.'],
        ]))->assertOk();

        Notification::assertNothingSent();

        // The plan itself is still updated, and the update still reaches the
        // audit trail — only the letter is held back.
        $plan = TechnicalPlan::firstWhere('token', $token);

        $this->assertSame('Parandatud lõpustseen.', $plan->extra['notes']);
        $this->assertSame(2, Activity::query()->forSubject($plan)->forEvent('submitted')->count());
    }

    public function test_resubmitting_a_plan_the_technician_confirmed_mails_no_one_again(): void
    {
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload(['submit' => true]))
            ->json('token');

        TechnicalPlan::firstWhere('token', $token)->update(['status' => TechnicalPlanStatus::Received]);

        Notification::fake();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'submit' => true,
        ]))->assertOk();

        Notification::assertNothingSent();
    }

    public function test_submitting_a_plan_saved_as_a_draft_still_mails_it_out(): void
    {
        config(['technical_plan.tech_email' => 'tehnikud@ruutu10.ee']);

        $token = $this->postJson(route('technical-plan.store'), $this->validPayload())->json('token');

        Notification::fake();

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'token' => $token,
            'submit' => true,
        ]))->assertOk();

        Notification::assertCount(2);
        Notification::assertSentTo($this->user, TechnicalPlanSubmitted::class);
    }

    public function test_the_submission_mail_carries_the_plan_and_its_sharing_link(): void
    {
        Storage::fake('local');

        $handle = $this->uploadHandle('tehnikaplaan.pdf');
        $sound = $this->soundHandle('avamuusika.mp3');
        $outro = $this->soundHandle('lopumuusika.mp3');
        // The mail names the performance the plan is attached to, not the meta
        // the wizard posted, so the duration it prints is this one.
        $performance = Performance::factory()
            ->for(Format::factory()->state(['name' => 'Festival 2026']))
            ->create(['duration' => 25]);

        $this->postJson(route('technical-plan.store'), $this->validPayload([
            'submit' => true,
            'meta' => ['performanceId' => $performance->id],
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Lavale tulek', 'light' => 'Soe üldvalgus', 'sounds' => [
                    $this->soundCue($sound, 'avamuusika.mp3'),
                    ['id' => 'heli-2', 'url' => 'https://example.com/vahemuusika.ogg', 'file' => null],
                    $this->soundCue($outro, 'lopumuusika.mp3', 'heli-3'),
                ], 'sound' => 'Fade sisse', 'notes' => 'Kõik laval'],
            ],
            'extra' => ['files' => [['id' => $handle]]],
        ]))->assertOk();

        $plan = TechnicalPlan::first();
        $mail = (new TechnicalPlanSubmitted($plan))->toMail($this->user);
        $html = $mail->render();

        $this->assertStringContainsString('Festival 2026', $mail->subject);
        $this->assertStringContainsString($plan->token, $html);
        $this->assertStringContainsString(route('technical-plan.public', $plan), $html);

        // The plan itself: the performance block, both sound answers, the
        // scenes with their uploaded sound file, equipment and the attachment.
        $this->assertStringContainsString('mart@naide.ee', $html);
        $this->assertStringContainsString('2 käsimikrofoni', $html);
        $this->assertStringContainsString('Lavale tulek', $html);
        $this->assertStringContainsString('Soe üldvalgus', $html);
        // Every cue of the scene reaches the mail, links included — the
        // technician plays them off this document.
        $this->assertStringContainsString('avamuusika.mp3', $html);
        $this->assertStringContainsString('https://example.com/vahemuusika.ogg', $html);
        $this->assertStringContainsString('lopumuusika.mp3', $html);
        $this->assertStringContainsString('Suitsumasin', $html);
        $this->assertStringContainsString('Palun jälgida ajakava.', $html);
        $this->assertStringContainsString('tehnikaplaan.pdf', $html);

        // The values the mail shares with the wizard's review page and the
        // printout are rendered by App\Http\Resources\PlanDocument, so the mail
        // is asserted on the presented wording rather than the stored value —
        // see tests/Feature/PlanDocumentTest.php for the rules themselves.
        $this->assertStringContainsString(__('plans.document.yes_with', ['text' => '2 käsimikrofoni']), $html);
        $this->assertStringContainsString(__('plans.document.minutes', ['minutes' => 25]), $html);
        // Smoke is allowed and the musician question was answered "no".
        $this->assertStringContainsString('>'.__('plans.document.yes').'</td>', $html);
        $this->assertStringContainsString('>'.__('plans.document.no').'</td>', $html);
    }

    public function test_a_new_plan_starts_at_revision_one(): void
    {
        $response = $this->savePlan()->assertOk();

        $this->assertSame(1, $response->json('revision'));
        $this->assertSame(1, TechnicalPlan::first()->revision);
    }

    public function test_a_save_that_changes_the_plan_moves_it_on_a_revision(): void
    {
        $token = $this->savePlan()->json('token');

        $response = $this->savePlan([
            'token' => $token,
            'baseRevision' => 1,
            'extra' => ['notes' => 'Uus märkus.'],
        ])->assertOk();

        $this->assertSame(2, $response->json('revision'));
        $this->assertSame(2, TechnicalPlan::first()->revision);
    }

    public function test_a_save_that_changes_nothing_keeps_the_revision(): void
    {
        $token = $this->savePlan()->json('token');

        $response = $this->savePlan(['token' => $token, 'baseRevision' => 1])->assertOk();

        $this->assertSame(1, $response->json('revision'));
        $this->assertSame(1, TechnicalPlan::first()->revision);
    }

    public function test_submitting_an_unchanged_draft_keeps_the_revision(): void
    {
        $token = $this->savePlan()->json('token');

        $this->savePlan(['token' => $token, 'baseRevision' => 1, 'submit' => true])->assertOk();

        $plan = TechnicalPlan::first();
        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->status);
        $this->assertSame(1, $plan->revision);
    }

    public function test_resaving_a_plan_with_its_files_as_the_server_returned_them_keeps_the_revision(): void
    {
        Storage::fake('local');

        $saved = $this->savePlan([
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Lavale tulek', 'light' => '', 'sounds' => [$this->soundCue($this->soundHandle())], 'sound' => '', 'notes' => ''],
            ],
            'extra' => ['files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]]],
        ])->assertOk();

        // The wizard adopts the stored handles the save hands back, and sends
        // those the next time.
        $scene = $saved->json('scenes.0');
        $files = array_map(
            fn (array $file): array => ['id' => $file['id'], 'name' => $file['name'], 'size' => $file['size']],
            $saved->json('files'),
        );

        $response = $this->savePlan([
            'token' => $saved->json('token'),
            'baseRevision' => 1,
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Lavale tulek', 'light' => '', 'sounds' => [[
                    'id' => $scene['sounds'][0]['id'],
                    'url' => '',
                    'file' => [
                        'id' => $scene['sounds'][0]['file']['id'],
                        'name' => $scene['sounds'][0]['file']['name'],
                        'size' => $scene['sounds'][0]['file']['size'],
                    ],
                ]], 'sound' => '', 'notes' => ''],
            ],
            'extra' => ['files' => $files],
        ])->assertOk();

        $this->assertSame(1, $response->json('revision'));
    }

    public function test_attaching_a_file_alone_moves_the_plan_on_a_revision(): void
    {
        Storage::fake('local');

        $token = $this->savePlan()->json('token');

        $response = $this->savePlan([
            'token' => $token,
            'baseRevision' => 1,
            'extra' => ['files' => [['id' => $this->uploadHandle(), 'name' => 'plaan.pdf', 'size' => 120]]],
        ])->assertOk();

        $this->assertSame(2, $response->json('revision'));
    }

    public function test_a_save_made_from_an_outdated_revision_is_refused(): void
    {
        $token = $this->planSavedByAnotherEditor();

        $this->savePlan([
            'token' => $token,
            'baseRevision' => 1,
            'extra' => ['notes' => 'Minu muudatus.'],
        ])
            ->assertStatus(409)
            ->assertJson(['stale' => true, 'revision' => 2]);

        $plan = TechnicalPlan::first();
        $this->assertSame('Teise inimese muudatus.', $plan->extra['notes']);
        $this->assertSame(2, $plan->revision);
    }

    public function test_an_outdated_save_is_refused_even_when_it_changes_nothing(): void
    {
        $token = $this->planSavedByAnotherEditor();

        $this->savePlan([
            'token' => $token,
            'baseRevision' => 1,
            'extra' => ['notes' => 'Teise inimese muudatus.'],
        ])->assertStatus(409);
    }

    public function test_an_outdated_submission_is_refused_and_tells_nobody(): void
    {
        Notification::fake();

        $token = $this->planSavedByAnotherEditor();

        $this->savePlan(['token' => $token, 'baseRevision' => 1, 'submit' => true])->assertStatus(409);

        $this->assertSame(TechnicalPlanStatus::Draft, TechnicalPlan::first()->status);
        Notification::assertNothingSent();
    }

    public function test_an_editor_may_overwrite_a_newer_revision_on_purpose(): void
    {
        $token = $this->planSavedByAnotherEditor();

        $response = $this->savePlan([
            'token' => $token,
            'baseRevision' => 1,
            'force' => true,
            'extra' => ['notes' => 'Minu muudatus.'],
        ])->assertOk();

        $this->assertSame(3, $response->json('revision'));
        $this->assertSame('Minu muudatus.', TechnicalPlan::first()->extra['notes']);
    }

    public function test_a_save_without_a_base_revision_is_not_checked(): void
    {
        // A wizard loaded before revisions existed sends none; its save goes
        // through as it always has.
        $token = $this->savePlan()->json('token');

        TechnicalPlan::first()->forceFill(['revision' => 5])->save();

        $this->savePlan(['token' => $token, 'extra' => ['notes' => 'Muudatus.']])
            ->assertOk()
            ->assertJson(['revision' => 6]);
    }

    public function test_the_wizard_is_handed_the_plans_revision(): void
    {
        $plan = TechnicalPlan::factory()->create(['user_id' => $this->user->id, 'revision' => 4]);

        $this->get(route('technical-plan.public', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('initialPlan.revision', 4));
    }

    public function test_the_plan_document_names_its_revision(): void
    {
        $plan = TechnicalPlan::factory()->create(['revision' => 7]);

        $document = PlanDocument::make(TechnicalPlanResource::make($plan)->resolve())->resolve();

        $this->assertSame(__('plans.document.revision', ['revision' => 7]), $document['revisionLabel']);
    }

    /**
     * An upcoming performance of a format put on by a team the signed-in user is a
     * member of — the setting in which a plan is somebody else's but still the
     * user's to see.
     */
    private function teamPerformance(): Performance
    {
        $team = Team::factory()->create();
        $team->members()->attach($this->user, ['role' => TeamRole::Member->value]);

        return Performance::factory()
            ->for(Format::factory()->state(['team_id' => $team->id]))
            ->create(['date' => now()->addWeek()->toDateString()]);
    }

    /**
     * Save through the wizard's endpoint, with the given fields over a valid
     * payload.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function savePlan(array $overrides = []): TestResponse
    {
        return $this->postJson(route('technical-plan.store'), $this->validPayload($overrides));
    }

    /**
     * A plan that somebody else has saved over since it was first written, so
     * it stands at revision 2 with their note. Returns its token.
     */
    private function planSavedByAnotherEditor(): string
    {
        $token = $this->savePlan()->json('token');

        $this->savePlan([
            'token' => $token,
            'baseRevision' => 1,
            'extra' => ['notes' => 'Teise inimese muudatus.'],
        ])->assertOk();

        return $token;
    }

    /**
     * Upload a fake file and return the handle the wizard would send on submit.
     */
    private function uploadHandle(string $name = 'plaan.pdf'): string
    {
        return $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create($name, 120, 'application/pdf'),
        ])->json('id');
    }

    /**
     * Upload a fake sound file and return the handle for a scene's sound file.
     */
    private function soundHandle(string $name = 'muusika.mp3'): string
    {
        return $this->postJson(route('attachments.store'), [
            'file' => UploadedFile::fake()->create($name, 120, 'audio/mpeg'),
            'collection' => TechnicalPlan::SOUND_COLLECTION,
        ])->json('id');
    }

    /**
     * One of a scene's cues, as the wizard submits an uploaded file.
     *
     * @return array{id: string, url: string, file: array{id: string, name: string, size: int}}
     */
    private function soundCue(string $handle, string $name = 'muusika.mp3', string $id = 'heli-1'): array
    {
        return [
            'id' => $id,
            'url' => '',
            'file' => ['id' => $handle, 'name' => $name, 'size' => 120],
        ];
    }
}
