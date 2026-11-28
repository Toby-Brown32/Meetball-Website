<?php

namespace App\Actions\Matches;

use App\Actions\BaseAction;
use App\Actions\Player\AdjustMissedGamesAction;
use App\Models\MatchPlayer;

class SaveMatchAppearanceAction extends BaseAction
{
    public function handle(
        int $matchId,
        int $seasonId,
        int $playerId,
        ?string $team,
        bool $played,
        bool $reserve,
        int $goals,
        int $assists,
        bool $playerOfMatch,
    ): MatchPlayer {
        $appearance = MatchPlayer::query()
            ->where('match_id', $matchId)
            ->where('player_id', $playerId)
            ->first() ?? new MatchPlayer;

        $wasMissed = $appearance->exists && $appearance->reserve && ! $appearance->played;

        $appearance->match_id = $matchId;
        $appearance->player_id = $playerId;
        $appearance->season_id = $seasonId;
        $appearance->team = $team;
        $appearance->played = $played;
        $appearance->reserve = $reserve;
        $appearance->goals = $goals;
        $appearance->assists = $assists;
        $appearance->player_of_match = $playerOfMatch;
        $appearance->save();

        AdjustMissedGamesAction::run(playerId: $playerId, wasMissed: $wasMissed, isMissed: $reserve && ! $played);

        return $appearance;
    }
}
