<?php

namespace Tests\Browser;

use App\Enums\PerformanceStaffRole;
use App\Models\Performance;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Putting somebody on a night's staff by hand from the performance page: the
 * person is found by typing part of their name and picking them from the
 * matches the server sends back.
 */
class AddPerformanceStaffTest extends DuskTestCase
{
    public function test_picking_a_match_puts_the_full_name_in_the_search_field_and_adds_them(): void
    {
        $technician = $this->technician();
        $performance = Performance::factory()->create();
        $guest = User::factory()->create(['name' => 'Kristjan Tamm-Saarepuu']);

        $this->browse(function (Browser $browser) use ($technician, $performance) {
            $browser->loginAs($technician)
                ->visit(route('formats.performances.show', [$performance->format_id, $performance->id]))
                ->waitFor('@add-staff-button')
                ->click('@add-staff-button')
                ->waitFor('@add-staff-user-search')
                ->type('@add-staff-user-search', 'Saarep')
                ->waitFor('@combobox-option')
                ->click('@combobox-option')
                ->waitUsing(5, 100, fn () => $browser->value('@add-staff-user-search') === 'Kristjan Tamm-Saarepuu')
                ->assertInputValue('@add-staff-user-search', 'Kristjan Tamm-Saarepuu')
                ->click('@add-staff-role-'.PerformanceStaffRole::Host->value)
                ->click('@add-staff-submit')
                ->waitForText($this->uiText('performances.staff.add.added'));
        });

        $this->assertDatabaseHas('performance_staff', [
            'performance_id' => $performance->id,
            'user_id' => $guest->id,
            'role' => PerformanceStaffRole::Host->value,
            'manually_added' => true,
        ]);
    }
}
