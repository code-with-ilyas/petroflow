<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseNineProfileAndDropdownTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_user_can_access_and_update_profile(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $this->get(route('profile.edit'))->assertStatus(200)->assertSee('My Profile');

        $this->post(route('profile.update'), [
            'name' => 'Tariq Mahmood Updated',
            'email' => 'single_updated@pso-erp.com',
        ])->assertRedirect();

        $this->assertEquals('Tariq Mahmood Updated', $owner->fresh()->name);
        $this->assertEquals('single_updated@pso-erp.com', $owner->fresh()->email);
    }

    public function test_dashboard_header_contains_profile_dropdown_and_home_page_shows_dashboard_link(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('My Profile &amp; Photo', false)
            ->assertSee('Public Home Page')
            ->assertSee('Sign Out');

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Dashboard')
            ->assertDontSee('Sign In');
    }
}
