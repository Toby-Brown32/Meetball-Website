<?php

namespace App\Actions\Draw;

use App\Actions\BaseAction;
use App\Models\PlannedGame;
use Carbon\CarbonInterface;
use LogicException;

class UpdatePlannedGameDateAction extends BaseAction
{
    /**
     * @param  PlannedGame  $plannedGame  The draw to move.
     * @param  CarbonInterface  $gameOn  The new game date.
     *
     * @throws LogicException
     */
    public function handle(PlannedGame $plannedGame, CarbonInterface $gameOn): PlannedGame
    {
        if ($plannedGame->isFinalised()) {
            throw new LogicException('This game has already been finalised.');
        }

        $plannedGame->game_on = $gameOn->toImmutable()->startOfDay();
        $plannedGame->save();

        return $plannedGame;
    }
}
