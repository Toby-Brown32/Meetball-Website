<?php

namespace App\Actions\Matches;

use App\Actions\BaseAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use Illuminate\Support\Facades\DB;
use Throwable;

class UpdateMatchAction extends BaseAction
{
    /**
     * @param  array<int|string, array<string, mixed>>  $players
     * @param  array<int, int|string>  $selected
     *
     * @throws Throwable
     */
    public function handle(
        FootballMatch $match,
        string $opponent,
        int $salmonGoals,
        int $opponentGoals,
        ?int $playerOfMatchId,
        array $players,
        array $selected,
    ): void {
        DB::beginTransaction();

        try {
            if ($playerOfMatchId && ! in_array($playerOfMatchId, $selected)) {
                $playerOfMatchId = null;
            }

            $match->salmon_goals = $salmonGoals;
            $match->bleu_goals = $opponent === 'Les Bleus' ? $opponentGoals : null;
            $match->lemon_goals = $opponent === 'Lemons' ? $opponentGoals : null;
            $match->green_goals = $opponent === 'Greens' ? $opponentGoals : null;
            $match->player_of_match_id = $playerOfMatchId;
            $match->save();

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
                    playerOfMatch: $playerOfMatchId == $playerId,
                );
            }

            MatchPlayer::query()
                ->where('match_id', $match->id)
                ->whereNotIn('player_id', $selected)
                ->delete();

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }
    }
}
