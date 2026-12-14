<?php

namespace Tests\Browser;

use App\Models\Performance;
use App\Models\User;
use Carbon\CarbonInterval;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * The browser tests must never make a real, billed Anthropic call. The app
 * under test runs in its own process, where Tests\TestCase's guard against
 * stray requests does not reach. Only the blank key in .env.dusk.local keeps
 * it offline.
 *
 * So this asks the served app itself: the wizard's AI review button reaches
 * the server, which answers that the review is not set up only when it has
 * no key. A change that hands the browser tests a real key fails here first.
 */
class OfflineTest extends DuskTestCase
{
    public function test_the_served_app_has_no_anthropic_key(): void
    {
        $performer = User::factory()->create();

        $performance = Performance::factory()
            ->performedBy($performer->currentTeam)
            ->startingIn(CarbonInterval::days(3))
            ->create();

        $this->browse(function (Browser $browser) use ($performer, $performance) {
            $browser->loginAs($performer)
                ->visit(route('technical-plan.index'))
                ->waitFor("@performance-option-{$performance->id}")
                ->click("@performance-option-{$performance->id}")
                ->click('@wizard-step-7')
                ->waitFor('@ai-review')
                ->click('@ai-review')
                ->waitForText(__('plans.ai_review.not_configured'));
        });
    }
}
