<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use App\Actions\Player\ResetMissedGamesAction;
use App\Models\Player;
use Tests\TestCase;

class ResetMissedTest extends TestCase
{
    public function test_it_sets_missed_games_to_zero_for_every_player_and_redirects(): void
    {
        $this->actingAsAdministrator();
        $first = Player::factory()->create(['forename' => 'First', 'missed_games' => 3]);
        $second = Player::factory()->create(['forename' => 'Second', 'missed_games' => 0]);
        $third = Player::factory()->create(['forename' => 'Third', 'missed_games' => 9]);

        $this->post(route('admin.players.reset_missed'))
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('success', 'Missed games reset to 0 for all players');

        $this->assertSame([0, 0, 0], Player::whereKey([$first->id, $second->id, $third->id])->pluck('missed_games')->all());
    }

    public function test_it_leaves_every_other_player_attribute_alone(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['forename' => 'Keep', 'surname' => 'Me', 'nickname' => 'Nick', 'player_level' => 5, 'missed_games' => 4]);

        $this->post(route('admin.players.reset_missed'));

        $this->assertDatabaseHas('players', ['id' => $player->id, 'forename' => 'Keep', 'surname' => 'Me', 'nickname' => 'Nick', 'player_level' => 5, 'missed_games' => 0]);
    }

    public function test_it_succeeds_when_there_are_no_players(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.reset_missed'))->assertRedirect(route('admin.players.index'));
    }

    public function test_it_resets_missed_games_with_the_reset_missed_games_action(): void
    {
        $this->actingAsAdministrator();
        ResetMissedGamesAction::shouldRun()->once();

        $this->post(route('admin.players.reset_missed'))->assertRedirect(route('admin.players.index'));
    }
}
