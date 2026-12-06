<?php

namespace Database\Seeders;

use App\Actions\GrantStaffAccess;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalUserSeeder extends Seeder
{
    /**
     * The local part of the development account's address; the domain is the
     * first of the house's own, so the account is staff the way real staff are.
     */
    public const LOCAL_PART = 'dev';

    /**
     * Known to anybody reading this file — which is why the account is only
     * ever made in the local environment.
     */
    public const PASSWORD = 'password';

    /**
     * Every role there is to hold, so a browser session signed in as this
     * account can reach every screen, and impersonate anyone to see the rest.
     *
     * @var array<int, string>
     */
    public const ROLES = [GrantStaffAccess::ROLE, 'technician', 'developer'];

    /**
     * Seed a signed-in-able house account for driving the app in a browser.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $email = self::email();

        $user = User::where('email', $email)->first()
            ?? User::factory()->create([
                'name' => 'Arendaja',
                'email' => $email,
                'password' => Hash::make(self::PASSWORD),
            ]);

        app(GrantStaffAccess::class)->handle($user);

        $user->syncRoles(self::ROLES);
    }

    /**
     * The development account's address.
     */
    public static function email(): string
    {
        /** @var array<int, string> $domains */
        $domains = config('mail.verified_email_domains', []);

        return self::LOCAL_PART.'@'.($domains[0] ?? 'example.com');
    }
}
