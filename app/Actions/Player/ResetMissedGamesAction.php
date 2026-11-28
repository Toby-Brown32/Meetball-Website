<?php

namespace App\Actions\Player;

use App\Actions\BaseAction;
use App\Models\Player;

class ResetMissedGamesAction extends BaseAction
{
    public function handle(): void
    {
        Player::query()->update(['missed_games' => 0]);
    }
}
