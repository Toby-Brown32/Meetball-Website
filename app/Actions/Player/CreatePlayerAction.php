<?php

namespace App\Actions\Player;

use App\Actions\BaseAction;
use App\Models\Player;

class CreatePlayerAction extends BaseAction
{
    public function handle(string $forename, string $surname, ?string $nickname, int $playerLevel, int $missedGames): Player
    {
        $player = new Player;
        $player->forename = $forename;
        $player->surname = $surname;
        $player->nickname = $nickname;
        $player->player_level = $playerLevel;
        $player->missed_games = $missedGames;
        $player->save();

        return $player;
    }
}
