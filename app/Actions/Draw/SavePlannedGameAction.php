<?php

namespace App\Actions\Draw;

use App\Actions\BaseAction;
use App\Enums\DraftSlotEnum;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Throwable;

class SavePlannedGameAction extends BaseAction
{
    /**
     * @param  list<int>  $salmons
     * @param  list<int>  $lemons
     * @param  list<int>  $reserves
     * @param  array<int, list<string>>|null  $reasons
     *
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws Throwable
     */
    public function handle(CarbonInterface $gameOn, array $salmons, array $lemons, array $reserves, ?array $reasons = null): PlannedGame
    {
        $everyone = [...$salmons, ...$lemons, ...$reserves];

        if (count($everyone) !== count(array_unique($everyone))) {
            throw new InvalidArgumentException('A player can only be in one place in the lineup.');
        }

        DB::beginTransaction();

        try {
            $game = PlannedGame::query()->whereDate('game_on', $gameOn->toDateString())->first() ?? new PlannedGame;

            if ($game->isFinalised()) {
                throw new LogicException('This game has already been finalised.');
            }

            $kept = $reasons ?? ($game->exists ? $game->players()->pluck('reasons', 'player_id')->all() : []);

            $game->game_on = $gameOn->toImmutable();
            $game->save();

            $game->players()->delete();

            foreach ([
                [DraftSlotEnum::SALMONS, $salmons],
                [DraftSlotEnum::LEMONS, $lemons],
                [DraftSlotEnum::RESERVE, $reserves],
            ] as [$slot, $playerIds]) {
                foreach ($playerIds as $position => $playerId) {
                    $row = new PlannedGamePlayer;
                    $row->planned_game_id = $game->id;
                    $row->player_id = $playerId;
                    $row->slot = $slot;
                    $row->position = $position;
                    $row->reasons = ($kept[$playerId] ?? []) === [] ? null : $kept[$playerId];
                    $row->save();
                }
            }

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        return $game;
    }
}
