<?php

namespace App\Services\Draw;

use App\Enums\DraftSlotEnum;
use App\Models\PlannedGame;
use App\Models\Player;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PlannedGameService
{
    public function forGameOn(CarbonInterface $gameOn): ?PlannedGame
    {
        return PlannedGame::query()->whereDate('game_on', $gameOn->toDateString())->first();
    }

    /**
     * @return array{A: array{players: Collection<int, Player>, level: int|float}, B: array{players: Collection<int, Player>, level: int|float}, reserves: Collection<int, Player>}
     */
    public function lineup(PlannedGame $game): array
    {
        $rows = $game->players()->with('player')->get();

        $inSlot = fn (DraftSlotEnum $slot): Collection => $rows
            ->filter(fn ($row) => $row->slot === $slot)
            ->map(fn ($row) => $row->player)
            ->filter()
            ->values();

        $salmons = $inSlot(DraftSlotEnum::SALMONS);
        $lemons = $inSlot(DraftSlotEnum::LEMONS);

        return [
            'A' => ['players' => $salmons, 'level' => $salmons->sum('player_level')],
            'B' => ['players' => $lemons, 'level' => $lemons->sum('player_level')],
            'reserves' => $inSlot(DraftSlotEnum::RESERVE),
        ];
    }

    /**
     * @return Collection<int, Player>
     */
    public function playersOutOfLineup(PlannedGame $game): Collection
    {
        return Player::query()
            ->whereNotIn('id', $game->players()->pluck('player_id'))
            ->orderBy('surname')
            ->orderBy('forename')
            ->get();
    }
}
