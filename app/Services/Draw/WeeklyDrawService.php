<?php

namespace App\Services\Draw;

use App\Models\FootballMatch;
use App\Models\Player;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class WeeklyDrawService
{
    public function __construct(
        private readonly GuaranteedPlayersService $guaranteedPlayers,
        private readonly DrawTeamsService $drawTeams,
    ) {}

    public function nextGameDate(): Carbon
    {
        $mostRecentMatch = FootballMatch::orderByDesc('match_date')->first();

        return $mostRecentMatch?->match_date
            ? Carbon::parse($mostRecentMatch->match_date)->addDays(7)
            : Carbon::now()->next(Carbon::THURSDAY);
    }

    /**
     * @param  Collection<int, Player>  $players
     * @param  array<int, int|string>  $selected
     * @return array<string, mixed>
     */
    public function draw(Collection $players, array $selected, bool $redraw): array
    {
        $selectedPlayers = $players->whereIn('id', $selected)->values();
        $offset = $redraw ? rand(0, $selectedPlayers->count() - 1) : 0;
        $selectedPlayers = $selectedPlayers->slice($offset)->concat($selectedPlayers->slice(0, $offset))->values();

        $result = $this->guaranteedPlayers->split($selectedPlayers);

        $teams = $this->drawTeams->draw($result->get('drawn', collect()));
        $teams['reserves'] = $result['reserves'];
        $teams['guaranteed'] = $result['guaranteed'];

        return $teams;
    }

    /**
     * @param  array<string, mixed>  $teams
     * @return array{salmons: list<int>, lemons: list<int>, reserves: list<int>}
     */
    public function lineupIds(array $teams): array
    {
        return [
            'salmons' => $teams['A']['players']->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'lemons' => $teams['B']['players']->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'reserves' => $teams['reserves']->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $teams
     * @return array<int, list<string>>
     */
    public function reasonsByPlayer(array $teams): array
    {
        $reasons = [];

        foreach ([$teams['A']['players'], $teams['B']['players'], $teams['reserves']] as $players) {
            foreach ($players as $player) {
                $playerReasons = $player->guaranteed_reasons ?? [];

                if ($playerReasons !== []) {
                    $reasons[(int) $player->id] = array_values($playerReasons);
                }
            }
        }

        return $reasons;
    }
}
