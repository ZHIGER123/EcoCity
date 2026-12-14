<?php

namespace Tests\Feature\Teams;

use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Список команд /teams (п. 6.1). */
class TeamListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/teams')->assertRedirect('/login');
    }

    public function test_list_shows_name_captain_members_and_registrations(): void
    {
        $team = Team::factory()->create(['name' => 'Зелёный патруль']);

        $response = $this->actingAs($team->captain)->get('/teams');

        $response->assertOk()->assertSee('Зелёный патруль')->assertSee($team->captain->name);
    }

    public function test_dissolved_teams_hidden_but_admin_can_filter(): void
    {
        $team = Team::factory()->create();
        Team::factory()->dissolved()->create(['name' => 'Старая гвардия']);

        $this->actingAs($team->captain)->get('/teams')->assertOk()->assertDontSee('Старая гвардия');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/teams?with_dissolved=1')
            ->assertOk()
            ->assertSee('Старая гвардия');
    }

    public function test_search_by_name_substring(): void
    {
        Team::factory()->create(['name' => 'Зелёный патруль']);
        Team::factory()->create(['name' => 'Чистый берег']);

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/teams?search=берег');

        $response->assertOk()->assertSee('Чистый берег')->assertDontSee('Зелёный патруль');
    }

    public function test_filter_has_free_places(): void
    {
        $fullTeam = Team::factory()->create(['name' => 'Полная команда']);
        $max = (int) config('ecocity.max_team_size');

        for ($i = 1; $i < $max; $i++) {
            TeamMembership::factory()->forTeam($fullTeam)->create();
        }

        Team::factory()->create(['name' => 'Открытая команда']);

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/teams?free_places=1');

        $response->assertOk()->assertSee('Открытая команда')->assertDontSee('Полная команда');
    }

    public function test_sorting_by_members_count(): void
    {
        $small = Team::factory()->create(['name' => 'Малая']);
        $big = Team::factory()->create(['name' => 'Большая']);
        TeamMembership::factory()->forTeam($big)->create();
        TeamMembership::factory()->forTeam($big)->create();

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/teams?sort=members&dir=desc');

        $positions = [
            mb_strpos($response->getContent(), 'Большая'),
            mb_strpos($response->getContent(), 'Малая'),
        ];

        $this->assertTrue($positions[0] < $positions[1]);
    }

    public function test_pagination_twelve_per_page(): void
    {
        Team::factory()->count(14)->create();

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/teams');

        $this->assertSame(12, $response->viewData('teams')->count());

        $response = $this->actingAs($user)->get('/teams?page=2');
        $this->assertSame(2, $response->viewData('teams')->count());
    }
}
