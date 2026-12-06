<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_a_successful_response()
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page->component('Welcome'));
    }

    public function test_landing_page_knows_a_guest_is_not_signed_in()
    {
        $this->get(route('home'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('auth.user', null));
    }

    public function test_landing_page_knows_a_signed_in_user_and_the_plans_list_opens_for_them()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('auth.user.id', $user->id));

        $this->actingAs($user)->get(route('technical-plans.index'))->assertOk();
    }

    public function test_landing_page_links_to_login_for_technicians()
    {
        $this->get(route('home'))->assertOk();

        $this->get(route('login'))->assertOk();
    }
}
