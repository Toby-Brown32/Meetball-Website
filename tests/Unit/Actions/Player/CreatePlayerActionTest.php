<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\CreatePlayerAction;
use App\Models\Player;
use Tests\TestCase;

class CreatePlayerActionTest extends TestCase
{
    public function test_it_saves_the_player_with_every_given_attribute(): void
    {
        $player = CreatePlayerAction::run(forename: 'Jane', surname: 'Doe', nickname: 'JD', playerLevel: 6, missedGames: 2);

        $saved = Player::sole();
        $this->assertTrue($saved->is($player));
        $this->assertSame(['Jane', 'Doe', 'JD', 6, 2], [$saved->forename, $saved->surname, $saved->nickname, $saved->player_level, $saved->missed_games]);
    }

    public function test_it_saves_a_missing_nickname_as_null(): void
    {
        CreatePlayerAction::run(forename: 'Jane', surname: 'Doe', nickname: null, playerLevel: 1, missedGames: 0);

        $this->assertNull(Player::sole()->nickname);
    }
}
