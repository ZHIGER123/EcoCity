<?php

namespace Tests\Feature\Teams;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Создание и редактирование команд (п. 6.3). */
class TeamCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_becomes_captain_and_member(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/teams/new', [
            'name' => 'Зелёный патруль',
            'description' => 'Описание команды',
        ]);

        $team = Team::query()->where('name', 'Зелёный патруль')->firstOrFail();

        $response->assertRedirect('/teams/'.$team->id);
        $this->assertSame($user->id, $team->captain_id);
        $this->assertTrue($user->activeMembership()->where('team_id', $team->id)->exists());
    }

    public function test_user_in_team_cannot_create_another_team(): void
    {
        $team = Team::factory()->create();

        $response = $this->actingAs($team->captain)->from('/teams/new')->post('/teams/new', [
            'name' => 'Другая команда',
        ]);

        $response->assertRedirect('/teams');
        $response->assertSessionHas('error');
        $this->assertSame(0, Team::query()->where('name', 'Другая команда')->count());
    }

    public function test_name_uniqueness_is_case_insensitive_and_space_collapsed(): void
    {
        Team::factory()->create(['name' => 'Зелёный патруль']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/teams/new')->post('/teams/new', [
            'name' => '  ЗЕЛЁНЫЙ   патруль ',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame(1, Team::query()->where('name', 'like', '%патруль')->count());
    }

    /** Генерируемый столбец unique_name_ci защищает и на уровне БД (п. 6.3, п. 11.1). */
    public function test_database_rejects_duplicate_active_name_in_different_case(): void
    {
        Team::factory()->create(['name' => 'Зелёный патруль']);

        $this->expectException(QueryException::class);

        Team::create([
            'name' => 'зелёный патруль',
            'captain_id' => User::factory()->create()->id,
        ]);
    }

    public function test_name_of_dissolved_team_can_be_reused(): void
    {
        Team::factory()->dissolved()->create(['name' => 'Старая гвардия']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/teams/new', [
            'name' => 'Старая гвардия',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Team::query()->where('name', 'Старая гвардия')->count());
    }

    public function test_name_validation_bounds(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/teams/new')->post('/teams/new', [
            'name' => 'аб',
        ]);
        $response->assertSessionHasErrors('name');

        $response = $this->actingAs($user)->from('/teams/new')->post('/teams/new', [
            'name' => str_repeat('ж', 51),
        ]);
        $response->assertSessionHasErrors('name');
    }

    public function test_captain_edits_name_and_description(): void
    {
        $team = Team::factory()->create(['name' => 'Старое название']);

        $response = $this->actingAs($team->captain)->post('/teams/'.$team->id.'/edit', [
            'name' => 'Новое название',
            'description' => 'Обновлённое описание',
        ]);

        $response->assertRedirect('/teams/'.$team->id);
        $this->assertSame('Новое название', $team->fresh()->name);
        $this->assertSame('Обновлённое описание', $team->fresh()->description);
    }

    public function test_non_captain_cannot_edit_team(): void
    {
        $team = Team::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($other)->from('/teams/'.$team->id)->post('/teams/'.$team->id.'/edit', [
            'name' => 'Захвачено',
        ]);

        $response->assertForbidden();
        $this->assertNotSame('Захвачено', $team->fresh()->name);
    }

    public function test_admin_cannot_edit_team_name(): void
    {
        $team = Team::factory()->create();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/teams/'.$team->id.'/edit', [
            'name' => 'Админское название',
        ]);

        $response->assertForbidden();
    }
}
