<?php

namespace Tests\Browser;

use App\Enums\TechnicalPlanStatus;
use App\Models\Performance;
use App\Models\TechnicalPlan;
use App\Models\User;
use Carbon\CarbonInterval;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * The wizard as a performer writes a plan in it: the stepper, the steps' own
 * fields, the copy of an unsaved plan the browser keeps, and the submission
 * that hands the plan to the crew. All of it is Vue, which no feature test
 * sees.
 */
class TechnicalPlanWizardTest extends DuskTestCase
{
    /**
     * Wizard positions on the stepper: 0 is the login step, 1–7 the wizard
     * steps in the order of STEP_LABELS.
     */
    private const STEP_INFO = 2;

    private const STEP_SOUND = 3;

    private const STEP_SCENES = 4;

    private const STEP_EQUIPMENT = 5;

    private const STEP_NOTES = 6;

    private const STEP_REVIEW = 7;

    /**
     * The local copy the wizard keeps of a plan that was never saved; see
     * resources/js/lib/technical-plan/draftStorage.ts.
     */
    private const DRAFT_STORAGE_KEY = 'r10-techplan-v1';

    public function test_a_performer_fills_every_step_and_submits_the_plan(): void
    {
        [$performer, $performance] = $this->performerWithUpcomingPerformance();

        $this->browse(function (Browser $browser) use ($performer, $performance) {
            $this->startPlanFor($browser, $performer, $performance);

            $this->answerSoundStep($browser);

            $browser->click($this->step(self::STEP_SCENES))
                ->waitFor('@add-scene')
                ->click('@add-scene')
                ->waitFor('@scene-name')
                // R10Input hands its attributes to the <input> itself.
                ->type('@scene-name', 'Lavale tulek');

            $browser->click($this->step(self::STEP_EQUIPMENT))
                ->waitFor('@add-equipment')
                ->click('@add-equipment')
                ->waitFor('@equipment-name')
                ->type('@equipment-name', 'Suitsumasin');

            $browser->click($this->step(self::STEP_NOTES))
                ->waitFor('@notes')
                ->type('@notes textarea', 'Palun hoidke saal pimedana kuni esimese stseenini.');

            // Steps are reached in any order once a night is picked; going back
            // to one already passed must not lose what was typed after it.
            $browser->click($this->step(self::STEP_INFO))
                ->waitForText($this->uiText('technicalPlan.standardInfo.venue.rider'))
                ->click($this->step(self::STEP_REVIEW))
                ->waitFor('@submit-plan')
                ->click('@submit-plan')
                ->waitForText($this->uiText('technicalPlan.review.submitted.title'));
        });

        $plan = TechnicalPlan::where('performance_id', $performance->id)->sole();

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->status);
        $this->assertNotNull($plan->submitted_at);
        $this->assertSame(1, $plan->revision);
        $this->assertTrue($plan->user->is($performer));

        $this->assertSame('2 käsimikrofoni lava servades', $plan->sound['micsDetail']);
        $this->assertContains('Lavale tulek', array_column($plan->scenes, 'name'));
        $this->assertSame('Suitsumasin', $plan->equipment['items'][0]['name']);
        $this->assertSame('Palun hoidke saal pimedana kuni esimese stseenini.', $plan->extra['notes']);
    }

    public function test_an_unsaved_plan_comes_back_on_the_same_step_after_a_reload(): void
    {
        [$performer, $performance] = $this->performerWithUpcomingPerformance();

        $this->browse(function (Browser $browser) use ($performer, $performance) {
            $this->startPlanFor($browser, $performer, $performance);

            $this->answerSoundStep($browser);

            $browser->click($this->step(self::STEP_NOTES))
                ->waitFor('@notes')
                ->type('@notes textarea', 'Mustand, mida pole salvestatud.')
                ->waitUntil(sprintf(
                    "(localStorage.getItem('%s') || '').includes('Mustand, mida pole salvestatud.')",
                    self::DRAFT_STORAGE_KEY,
                ))
                ->refresh()
                ->waitFor('@notes')
                ->assertInputValue('@notes textarea', 'Mustand, mida pole salvestatud.')
                ->click($this->step(self::STEP_SOUND))
                ->waitFor('@sound-mics-detail')
                ->assertInputValue('@sound-mics-detail textarea', '2 käsimikrofoni lava servades');
        });

        $this->assertSame(0, TechnicalPlan::count());
    }

    /**
     * A performer whose own team plays a night three days from now: the
     * wizard's main reader, and the one whose rights to the plan come from
     * the team rather than from a house-wide role.
     *
     * @return array{0: User, 1: Performance}
     */
    private function performerWithUpcomingPerformance(): array
    {
        $performer = User::factory()->create();

        $performance = Performance::factory()
            ->performedBy($performer->currentTeam)
            ->startingIn(CarbonInterval::days(3))
            ->create();

        return [$performer, $performance];
    }

    private function startPlanFor(Browser $browser, User $performer, Performance $performance): void
    {
        $option = "@performance-option-{$performance->id}";

        $browser->loginAs($performer)
            ->visit(route('technical-plan.index'))
            ->waitFor($option)
            ->click($option);
    }

    /**
     * The sound step is the one the server holds a submitted plan to: both
     * questions have to be answered, and a "yes" has to say what.
     */
    private function answerSoundStep(Browser $browser): void
    {
        $browser->click($this->step(self::STEP_SOUND))
            ->waitFor('@sound-mics-mode')
            ->click('@sound-mics-mode @option-yes')
            ->waitFor('@sound-mics-detail')
            ->type('@sound-mics-detail textarea', '2 käsimikrofoni lava servades')
            ->click('@sound-musician-mode @option-no');
    }

    private function step(int $position): string
    {
        return "@wizard-step-{$position}";
    }
}
