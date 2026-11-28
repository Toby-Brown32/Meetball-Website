<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\AdjustMissedGamesAction;
use App\Models\Player;
use Tests\TestCase;

class AdjustMissedGamesActionTest extends TestCase
{
    public function test_it_adds_one_when_the_player_has_newly_missed_a_game(): void
    {
        $player = Player::factory()->create(['missed_games' => 2]);
        $other = Player::factory()->create(['missed_games' => 2]);

        AdjustMissedGamesAction::run(playerId: $player->id, wasMissed: false, isMissed: true);

        $this->assertSame(3, $player->fresh()->missed_games);
        $this->assertSame(2, $other->fresh()->missed_games);
    }

    public function test_it_takes_one_back_when_the_player_no_longer_missed_the_game(): void
    {
        $player = Player::factory()->create(['missed_games' => 2]);

        AdjustMissedGamesAction::run(playerId: $player->id, wasMissed: true, isMissed: false);

        $this->assertSame(1, $player->fresh()->missed_games);
    }

    public function test_it_never_goes_below_zero(): void
    {
        $player = Player::factory()->create(['missed_games' => 0]);

        AdjustMissedGamesAction::run(playerId: $player->id, wasMissed: true, isMissed: false);

        $this->assertSame(0, $player->fresh()->missed_games);
    }

    public function test_it_changes_nothing_when_the_missed_state_is_unchanged(): void
    {
        $missedBefore = Player::factory()->create(['missed_games' => 2]);
        $playedBefore = Player::factory()->create(['missed_games' => 2]);

        AdjustMissedGamesAction::run(playerId: $missedBefore->id, wasMissed: true, isMissed: true);
        AdjustMissedGamesAction::run(playerId: $playedBefore->id, wasMissed: false, isMissed: false);

        $this->assertSame([2, 2], [$missedBefore->fresh()->missed_games, $playedBefore->fresh()->missed_games]);
    }
}
