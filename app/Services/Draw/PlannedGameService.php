<?php

namespace App\Services\Draw;

use App\Enums\DraftSlotEnum;
use App\Models\FootballMatch;
use App\Models\PlannedGame;
use App\Models\Player;
use App\Models\Season;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PlannedGameService
{
    public function openGame(): ?PlannedGame
    {
        $latestMatchDate = $this->latestMatchDate();

        return PlannedGame::query()
            ->whereNull('match_id')
            ->when($latestMatchDate !== null, fn ($query) => $query->whereDate('game_on', '>', $latestMatchDate))
            ->orderByDesc('game_on')
            ->first();
    }

    public function canDrawOn(string $date, ?PlannedGame $movingGame = null): bool
    {
        $latestMatchDate = $this->latestMatchDate();

        if ($latestMatchDate !== null && $date <= $latestMatchDate) {
            return false;
        }

        return ! PlannedGame::query()
            ->whereDate('game_on', $date)
            ->when($movingGame !== null, fn ($query) => $query->whereKeyNot($movingGame?->getKey()))
            ->exists();
    }

    private function latestMatchDate(): ?string
    {
        $latestMatchDate = FootballMatch::query()->max('match_date');

        return is_string($latestMatchDate) ? substr($latestMatchDate, 0, 10) : null;
    }

    public function canFinalise(?PlannedGame $game): bool
    {
        return $game !== null
            && ! $game->isFinalised()
            && $game->players()->whereIn('slot', [DraftSlotEnum::SALMONS->value, DraftSlotEnum::LEMONS->value])->exists();
    }

    public function seasonFor(CarbonInterface $gameOn): ?Season
    {
        return Season::query()
            ->whereDate('start_date', '<=', $gameOn->toDateString())
            ->whereDate('end_date', '>=', $gameOn->toDateString())
            ->orderByDesc('start_date')
            ->first() ?? Season::query()->orderByDesc('start_date')->first();
    }

    /**
     * @return array{A: array{players: Collection<int, Player>, level: int|float}, B: array{players: Collection<int, Player>, level: int|float}, reserves: Collection<int, Player>, guaranteed: Collection<int, Player>}
     */
    public function lineup(PlannedGame $game): array
    {
        $rows = $game->players()->with('player')->get();

        $inSlot = function (DraftSlotEnum $slot) use ($rows): Collection {
            $players = new Collection;

            foreach ($rows as $row) {
                $player = $row->player;

                if ($row->slot !== $slot || $player === null) {
                    continue;
                }

                $reasons = $row->reasons ?? [];
                $isReserve = $slot === DraftSlotEnum::RESERVE;

                $player->guaranteed_reasons = $reasons;
                $player->guaranteed = ! $isReserve && $reasons !== [];
                $player->is_reserve_overflow = $isReserve && $reasons !== [];

                $players->push($player);
            }

            return $players;
        };

        $salmons = $inSlot(DraftSlotEnum::SALMONS);
        $lemons = $inSlot(DraftSlotEnum::LEMONS);

        return [
            'A' => ['players' => $salmons, 'level' => $salmons->sum('player_level')],
            'B' => ['players' => $lemons, 'level' => $lemons->sum('player_level')],
            'reserves' => $inSlot(DraftSlotEnum::RESERVE),
            'guaranteed' => $salmons->concat($lemons)->filter(fn (Player $player) => $player->guaranteed)->values(),
        ];
    }

    /**
     * @return list<int>
     */
    public function playerIds(PlannedGame $game): array
    {
        return array_values($game->players()->pluck('player_id')->map(fn ($id) => (int) $id)->all());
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
