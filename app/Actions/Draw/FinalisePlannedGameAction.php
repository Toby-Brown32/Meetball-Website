<?php

namespace App\Actions\Draw;

use App\Actions\BaseAction;
use App\Actions\Matches\CreateMatchAction;
use App\Actions\Matches\SaveMatchAppearanceAction;
use App\Enums\DraftSlotEnum;
use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\PlannedGame;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

class FinalisePlannedGameAction extends BaseAction
{
    /**
     * @throws LogicException
     * @throws Throwable
     */
    public function handle(PlannedGame $game, int $seasonId): FootballMatch
    {
        if ($game->isFinalised()) {
            throw new LogicException('This game has already been finalised.');
        }

        DB::beginTransaction();

        try {
            $match = CreateMatchAction::run(
                seasonId: $seasonId,
                matchDate: $game->game_on->toDateString(),
                salmonGoals: null,
                bleuGoals: null,
                lemonGoals: null,
                greenGoals: null,
                playerOfMatchId: null,
            );

            foreach ($game->players()->get() as $row) {
                $isReserve = $row->slot === DraftSlotEnum::RESERVE;

                SaveMatchAppearanceAction::run(
                    matchId: $match->id,
                    seasonId: $seasonId,
                    playerId: $row->player_id,
                    team: match ($row->slot) {
                        DraftSlotEnum::SALMONS => TeamsEnum::SALMONS->value,
                        DraftSlotEnum::LEMONS => TeamsEnum::LEMONS->value,
                        DraftSlotEnum::RESERVE => null,
                    },
                    played: ! $isReserve,
                    reserve: $isReserve,
                    goals: 0,
                    assists: 0,
                    playerOfMatch: false,
                );
            }

            $game->match_id = $match->id;
            $game->save();

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        return $match;
    }
}
