<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use App\Actions\Player\DeletePlayerAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    public function test_it_deletes_a_player_without_match_history(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();
        $other = Player::factory()->create();

        $this->delete(route('admin.players.destroy', $player))
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('success', 'Player deleted successfully');

        $this->assertDatabaseMissing('players', ['id' => $player->id]);
        $this->assertDatabaseHas('players', ['id' => $other->id]);
    }

    public function test_it_refuses_to_delete_a_player_who_played(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();
        $match = FootballMatch::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($match->season)->for($player)->create();

        $this->from(route('admin.players.index'))
            ->delete(route('admin.players.destroy', $player))
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('error', 'Cannot delete a player with match history.')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('players', ['id' => $player->id]);
    }

    public function test_it_refuses_to_delete_a_player_who_was_only_ever_a_reserve(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();
        $match = FootballMatch::factory()->create();
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($match->season)->for($player)->create();

        $this->delete(route('admin.players.destroy', $player))->assertSessionHas('error');

        $this->assertDatabaseHas('players', ['id' => $player->id]);
    }

    public function test_it_returns_not_found_for_an_unknown_player(): void
    {
        $this->actingAsAdministrator();

        $this->delete(route('admin.players.destroy', 999999))->assertNotFound();
    }

    public function test_it_deletes_a_player_without_history_with_the_delete_player_action(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();
        DeletePlayerAction::shouldRun()->once()->withArgs(fn (Player $given) => $given->is($player));

        $this->delete(route('admin.players.destroy', $player))->assertRedirect(route('admin.players.index'));
    }

    public function test_it_does_not_run_the_delete_player_action_for_a_player_with_match_history(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        DeletePlayerAction::shouldRun()->never();

        $this->delete(route('admin.players.destroy', $player))->assertSessionHas('error');
    }
}
