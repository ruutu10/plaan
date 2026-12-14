<?php

namespace Tests\Feature\Users;

use App\Http\Controllers\Users\ImpersonationController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private function developer(): User
    {
        return User::factory()->create()->assignRole('developer');
    }

    public function test_the_developer_role_carries_impersonation_and_account_management(): void
    {
        $developer = $this->developer();

        $this->assertTrue($developer->can(User::IMPERSONATE_PERMISSION));
        $this->assertTrue($developer->can(User::MANAGE_PERMISSION));
    }

    public function test_technicians_and_staff_cannot_impersonate(): void
    {
        $this->assertFalse($this->technician()->can(User::IMPERSONATE_PERMISSION));
        $this->assertFalse(User::factory()->create()->assignRole('staff')->can(User::IMPERSONATE_PERMISSION));
    }

    public function test_a_developer_signs_in_as_another_account(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($developer)
            ->post(route('admin.users.impersonate', $subject))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas(ImpersonationController::SESSION_KEY, $developer->id);

        $this->assertAuthenticatedAs($subject);
    }

    public function test_starting_from_an_inertia_visit_forces_a_full_page_load(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($developer)
            ->withHeader('X-Inertia', 'true')
            ->post(route('admin.users.impersonate', $subject))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('dashboard'));

        $this->assertAuthenticatedAs($subject);
    }

    public function test_returning_from_an_inertia_visit_forces_a_full_page_load(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($subject)
            ->withSession([ImpersonationController::SESSION_KEY => $developer->id])
            ->withHeader('X-Inertia', 'true')
            ->delete(route('impersonation.destroy'))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('admin.users.edit', $subject));

        $this->assertAuthenticatedAs($developer);
    }

    public function test_impersonating_sets_no_remember_me_cookie(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $response = $this->actingAs($developer)->post(route('admin.users.impersonate', $subject));

        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertStringStartsNotWith('remember_web_', $cookie->getName());
        }
    }

    public function test_every_page_names_the_developer_behind_the_session(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($subject)
            ->withSession([ImpersonationController::SESSION_KEY => $developer->id])
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.id', $subject->id)
                ->where('auth.impersonator.id', $developer->id)
                ->where('auth.impersonator.name', $developer->name));
    }

    public function test_an_ordinary_session_names_no_impersonator(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.impersonator', null));
    }

    public function test_a_user_without_the_permission_cannot_impersonate(): void
    {
        $technician = $this->technician();
        $subject = User::factory()->create();

        $this->actingAs($technician)
            ->post(route('admin.users.impersonate', $subject))
            ->assertForbidden();

        $this->assertAuthenticatedAs($technician);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->post(route('admin.users.impersonate', User::factory()->create()))
            ->assertRedirect(route('login'));
    }

    public function test_a_developer_cannot_impersonate_themselves(): void
    {
        $developer = $this->developer();

        $this->actingAs($developer)
            ->post(route('admin.users.impersonate', $developer))
            ->assertForbidden();
    }

    public function test_a_developer_can_impersonate_another_developer(): void
    {
        $developer = $this->developer();
        $other = $this->developer();

        $this->actingAs($developer)
            ->post(route('admin.users.impersonate', $other))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($other);
    }

    public function test_an_impersonation_cannot_start_another(): void
    {
        $developer = $this->developer();
        $impersonated = $this->developer();
        $third = User::factory()->create();

        $this->actingAs($impersonated)
            ->withSession([ImpersonationController::SESSION_KEY => $developer->id])
            ->post(route('admin.users.impersonate', $third))
            ->assertForbidden();

        $this->assertAuthenticatedAs($impersonated);
    }

    public function test_the_edit_screen_offers_impersonation_to_developers_only(): void
    {
        $subject = User::factory()->create();

        $this->actingAs($this->developer())
            ->getJson(route('api.users.show', $subject))
            ->assertJsonPath('permissions.canImpersonate', true);

        $this->actingAs($this->technician())
            ->getJson(route('api.users.show', $subject))
            ->assertJsonPath('permissions.canImpersonate', false);
    }

    public function test_the_edit_screen_does_not_offer_impersonating_yourself(): void
    {
        $developer = $this->developer();

        $this->actingAs($developer)
            ->getJson(route('api.users.show', $developer))
            ->assertJsonPath('permissions.canImpersonate', false);
    }

    public function test_returning_gives_the_session_back_to_the_developer(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($subject)
            ->withSession([ImpersonationController::SESSION_KEY => $developer->id])
            ->delete(route('impersonation.destroy'))
            ->assertRedirect(route('admin.users.edit', $subject))
            ->assertSessionMissing(ImpersonationController::SESSION_KEY);

        $this->assertAuthenticatedAs($developer);
    }

    public function test_returning_works_for_an_unverified_account(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->unverified()->create();

        $this->actingAs($subject)
            ->withSession([ImpersonationController::SESSION_KEY => $developer->id])
            ->delete(route('impersonation.destroy'))
            ->assertRedirect(route('admin.users.edit', $subject));

        $this->assertAuthenticatedAs($developer);
    }

    public function test_returning_without_an_impersonation_is_refused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('impersonation.destroy'))
            ->assertForbidden();

        $this->assertAuthenticatedAs($user);
    }

    public function test_returning_to_a_developer_account_that_is_gone_signs_out(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();
        $developerId = $developer->id;
        $developer->delete();

        $this->actingAs($subject)
            ->withSession([ImpersonationController::SESSION_KEY => $developerId])
            ->delete(route('impersonation.destroy'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_signing_out_while_impersonating_ends_the_whole_session(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($subject)
            ->withSession([ImpersonationController::SESSION_KEY => $developer->id])
            ->post(route('logout'))
            ->assertSessionMissing(ImpersonationController::SESSION_KEY);

        $this->assertGuest();
    }

    public function test_starting_and_ending_are_on_the_audit_trail(): void
    {
        $developer = $this->developer();
        $subject = User::factory()->create();

        $this->actingAs($developer)->post(route('admin.users.impersonate', $subject));
        $this->delete(route('impersonation.destroy'));

        $started = Activity::query()->forEvent('impersonation_started')->sole();
        $this->assertTrue($started->subject->is($subject));
        $this->assertTrue($started->causer->is($developer));

        $stopped = Activity::query()->forEvent('impersonation_stopped')->sole();
        $this->assertTrue($stopped->subject->is($subject));
        $this->assertTrue($stopped->causer->is($developer));

        $this->assertAuthenticatedAs($developer);
    }

    public function test_the_role_and_permission_have_estonian_labels(): void
    {
        $this->assertTrue(Lang::has('roles.developer', 'et', false));
        $this->assertTrue(Lang::has('permissions.users.impersonate', 'et', false));
    }
}
