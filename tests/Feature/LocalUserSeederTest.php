<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Database\Seeders\LocalUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The local development database carries one known account that holds every
 * role, so the app can be driven in a browser without signing up first — and
 * that account is never made anywhere but locally.
 */
class LocalUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.verified_email_domains' => ['ruutu10.ee', 'r10.ee'],
            'teams.theatre_team_name' => 'Ruutu10',
        ]);
    }

    public function test_it_seeds_a_house_account_holding_every_role_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->seed(LocalUserSeeder::class);

        $user = User::where('email', 'dev@ruutu10.ee')->firstOrFail();

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->hasAllRoles(LocalUserSeeder::ROLES));
        $this->assertTrue($user->teams->contains('name', 'Ruutu10'));
    }

    public function test_the_seeded_account_can_sign_in_with_its_known_password(): void
    {
        $this->app['env'] = 'local';

        $this->seed(LocalUserSeeder::class);

        // Back to testing, or the CSRF check — skipped only under unit tests — rejects the login.
        $this->app['env'] = 'testing';

        $this->post(route('login.store'), [
            'email' => 'dev@ruutu10.ee',
            'password' => LocalUserSeeder::PASSWORD,
        ]);

        $this->assertAuthenticatedAs(User::where('email', 'dev@ruutu10.ee')->firstOrFail());
    }

    public function test_seeding_twice_leaves_one_account(): void
    {
        $this->app['env'] = 'local';

        $this->seed(LocalUserSeeder::class);
        $this->seed(LocalUserSeeder::class);

        $this->assertSame(1, User::where('email', 'dev@ruutu10.ee')->count());
        $this->assertSame(1, Team::where('name', 'Ruutu10')->count());
    }

    public function test_it_seeds_nothing_outside_the_local_environment(): void
    {
        $this->app['env'] = 'production';

        // Straight to the seeder: db:seed itself stops to ask before seeding production.
        $this->app->make(LocalUserSeeder::class)->run();

        $this->assertDatabaseMissing('users', ['email' => 'dev@ruutu10.ee']);
    }
}
