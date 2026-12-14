<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;

/**
 * Every page in the admin sidebar opens and renders without a script error.
 * The feature tests prove each controller answers, but a Vue page can still
 * break in the browser after the server has done its part.
 */
class AdminPagesTest extends DuskTestCase
{
    /**
     * The admin sidebar, top to bottom: each page's route and the interface
     * text key of its title.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['dashboard', 'nav.dashboard'],
            'formats' => ['formats.index', 'nav.formats'],
            'submitted plans' => ['technical-plans.index', 'technicalPlan.index.title'],
            'performances' => ['admin.performances.index', 'nav.performances'],
            'teams' => ['admin.teams.index', 'nav.teams'],
            'users' => ['admin.users.index', 'nav.users'],
            'audit log' => ['admin.audit-log.index', 'nav.auditLog'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_an_admin_page_renders_without_script_errors(string $routeName, string $titleKey): void
    {
        // Technician opens the house-wide screens, developer the account ones.
        $admin = User::factory()->create()->assignRole(['technician', 'developer']);
        $title = $this->uiText($titleKey);

        $this->browse(function (Browser $browser) use ($admin, $routeName, $title) {
            $browser->loginAs($admin)
                ->visit(route($routeName))
                ->waitFor('main')
                ->assertTitleContains($title);

            $this->assertSame([], $this->scriptErrors($browser), "{$routeName} logged script errors.");
        });
    }

    /**
     * What the page wrote to the console at error level since it loaded.
     *
     * @return list<string>
     */
    private function scriptErrors(Browser $browser): array
    {
        $errors = [];

        foreach ($browser->driver->manage()->getLog('browser') as $entry) {
            if ($entry['level'] === 'SEVERE') {
                $errors[] = $entry['message'];
            }
        }

        return $errors;
    }
}
