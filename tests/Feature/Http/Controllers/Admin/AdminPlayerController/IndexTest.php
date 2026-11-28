<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use App\Models\Player;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_lists_players_ordered_by_surname_then_forename(): void
    {
        $this->actingAsAdministrator();
        $zoeSmith = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $annSmith = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Smith']);
        $bobAbel = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Abel']);

        $this->get(route('admin.players.index'))
            ->assertOk()
            ->assertViewIs('admin.players.index')
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$bobAbel->id, $annSmith->id, $zoeSmith->id]);
    }

    public function test_it_shows_each_players_name_nickname_level_and_missed_games(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['forename' => 'Sam', 'surname' => 'Smith', 'nickname' => 'Sammy', 'player_level' => 7, 'missed_games' => 4]);

        $this->get(route('admin.players.index'))
            ->assertSeeText('Sam Smith')
            ->assertSeeText('Sammy')
            ->assertSeeText('7')
            ->assertSeeText('4')
            ->assertSee(route('admin.players.edit', $player), false)
            ->assertSee(route('admin.players.destroy', $player), false)
            ->assertSee(route('admin.players.reset_missed'), false)
            ->assertSee(route('admin.players.create'), false);
    }

    public function test_it_shows_a_dash_for_a_missing_nickname(): void
    {
        $this->actingAsAdministrator();
        Player::factory()->create(['nickname' => null]);

        $this->get(route('admin.players.index'))->assertSeeText('—');
    }

    public function test_it_shows_an_empty_state_when_there_are_no_players(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.players.index'))->assertOk()->assertSeeText('No players found.');
    }

    public function test_it_shows_success_and_error_flash_messages(): void
    {
        $this->actingAsAdministrator();

        $this->withSession(['success' => 'Saved it', 'error' => 'Could not do it'])
            ->get(route('admin.players.index'))
            ->assertSeeText('Saved it')
            ->assertSeeText('Could not do it');
    }
}
