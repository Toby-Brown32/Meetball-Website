<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\UpdatePlayerAction;
use App\Models\Player;
use Tests\TestCase;

class UpdatePlayerActionTest extends TestCase
{
    public function test_it_updates_every_attribute_of_only_the_given_player(): void
    {
        $player = Player::factory()->create(['forename' => 'Old', 'surname' => 'Name', 'nickname' => 'Nick', 'player_level' => 2, 'missed_games' => 1]);
        $other = Player::factory()->create(['forename' => 'Other', 'player_level' => 7]);

        UpdatePlayerAction::run(player: $player, forename: 'New', surname: 'Person', nickname: null, playerLevel: 5, missedGames: 4);

        $saved = $player->fresh();
        $this->assertSame(['New', 'Person', null, 5, 4], [$saved->forename, $saved->surname, $saved->nickname, $saved->player_level, $saved->missed_games]);
        $this->assertSame(['Other', 7], [$other->fresh()->forename, $other->fresh()->player_level]);
    }
}
