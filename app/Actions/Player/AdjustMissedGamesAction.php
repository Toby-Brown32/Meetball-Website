<?php

namespace App\Actions\Player;

use App\Actions\BaseAction;
use App\Models\Player;

class AdjustMissedGamesAction extends BaseAction
{
    public function handle(int $playerId, bool $wasMissed, bool $isMissed): void
    {
        if ($isMissed && ! $wasMissed) {
            Player::query()->whereKey($playerId)->increment('missed_games');
        } elseif ($wasMissed && ! $isMissed) {
            Player::query()->whereKey($playerId)->where('missed_games', '>', 0)->decrement('missed_games');
        }
    }
}
