<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * The login form asks for an address first and only then offers the ways in:
 * a mailed link or a password. The password field is revealed by the page's
 * own script, which is what this walks through.
 */
class LoginTest extends DuskTestCase
{
    public function test_a_user_signs_in_with_a_password_and_lands_on_the_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'esineja@example.com',
            'password' => Hash::make('salasona-123'),
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit(route('login'))
                ->type('email', 'esineja@example.com')
                ->waitFor('@enter-password-button')
                ->click('@enter-password-button')
                ->waitFor('input[name="password"]')
                ->type('password', 'salasona-123')
                ->click('@login-button')
                ->waitForLocation('/admin/dashboard')
                ->assertTitleContains($this->uiText('nav.dashboard'))
                ->assertAuthenticatedAs($user);
        });
    }

    public function test_a_wrong_password_keeps_the_user_on_the_login_page(): void
    {
        User::factory()->create([
            'email' => 'esineja@example.com',
            'password' => Hash::make('salasona-123'),
        ]);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('login'))
                ->type('email', 'esineja@example.com')
                ->waitFor('@enter-password-button')
                ->click('@enter-password-button')
                ->waitFor('input[name="password"]')
                ->type('password', 'vale-parool')
                ->click('@login-button')
                ->waitForText('These credentials do not match our records.', 10)
                ->assertPathIs('/login');
        });
    }
}
