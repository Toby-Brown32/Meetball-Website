<?php

namespace App\Actions\Matches;

use App\Actions\BaseAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use Illuminate\Support\Facades\DB;
use Throwable;

class StoreMatchPlayerStatsAction extends BaseAction
{
    /**
     * @param  array<int|string, array<string, mixed>>  $players
     * @param  array<int, int|string>  $selected
     *
     * @throws Throwable
     */
    public function handle(FootballMatch $match, array $players, array $selected): void
    {
        DB::beginTransaction();

        try {
            $tickedPlayerOfMatchId = collect($selected)
                ->first(fn ($playerId) => ! empty($players[$playerId]['player_of_match']));
            $playerOfMatchId = $tickedPlayerOfMatchId ?? $match->player_of_match_id;

            foreach ($selected as $playerId) {
                $data = $players[$playerId] ?? [];

                SaveMatchAppearanceAction::run(
                    matchId: $match->id,
                    seasonId: $match->season_id,
                    playerId: (int) $playerId,
                    team: $data['team'] ?? null,
                    played: ! empty($data['played']),
                    reserve: ! empty($data['reserve']),
                    goals: (int) ($data['goals'] ?? 0),
                    assists: (int) ($data['assists'] ?? 0),
                    playerOfMatch: $playerOfMatchId !== null && (int) $playerOfMatchId === (int) $playerId,
                );
            }

            if ($tickedPlayerOfMatchId !== null) {
                $match->player_of_match_id = (int) $tickedPlayerOfMatchId;
                $match->save();

                MatchPlayer::query()
                    ->where('match_id', $match->id)
                    ->where('player_id', '!=', $tickedPlayerOfMatchId)
                    ->update(['player_of_match' => false]);
            }

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }
    }
}
