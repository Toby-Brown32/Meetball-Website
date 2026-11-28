<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\ResetMissedGamesAction;
use App\Models\Player;
use Tests\TestCase;

class ResetMissedGamesActionTest extends TestCase
{
    public function test_it_sets_missed_games_to_zero_for_every_player_and_changes_nothing_else(): void
    {
        $first = Player::factory()->create(['forename' => 'First', 'missed_games' => 5]);
        $second = Player::factory()->create(['forename' => 'Second', 'missed_games' => 0]);
        $third = Player::factory()->create(['forename' => 'Third', 'missed_games' => 12]);

        ResetMissedGamesAction::run();

        $this->assertSame([0, 0, 0], [$first->fresh()->missed_games, $second->fresh()->missed_games, $third->fresh()->missed_games]);
        $this->assertSame('First', $first->fresh()->forename);
    }
}
