<?php

namespace App\Actions\Player;

use App\Actions\BaseAction;
use App\Models\Player;

class UpdatePlayerAction extends BaseAction
{
    public function handle(Player $player, string $forename, string $surname, ?string $nickname, int $playerLevel, int $missedGames): Player
    {
        $player->forename = $forename;
        $player->surname = $surname;
        $player->nickname = $nickname;
        $player->player_level = $playerLevel;
        $player->missed_games = $missedGames;
        $player->save();

        return $player;
    }
}
