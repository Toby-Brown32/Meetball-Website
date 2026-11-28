<?php

namespace App\Actions\Matches;

use App\Actions\BaseAction;
use App\Models\FootballMatch;

class CreateMatchAction extends BaseAction
{
    public function handle(
        int $seasonId,
        string $matchDate,
        ?int $salmonGoals,
        ?int $bleuGoals,
        ?int $lemonGoals,
        ?int $greenGoals,
        ?int $playerOfMatchId,
    ): FootballMatch {
        $match = new FootballMatch;
        $match->season_id = $seasonId;
        $match->match_date = $matchDate;
        $match->salmon_goals = $salmonGoals;
        $match->bleu_goals = $bleuGoals;
        $match->lemon_goals = $lemonGoals;
        $match->green_goals = $greenGoals;
        $match->player_of_match_id = $playerOfMatchId;
        $match->save();

        return $match;
    }
}
