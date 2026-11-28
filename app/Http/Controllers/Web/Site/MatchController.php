<?php

namespace App\Http\Controllers\Web\Site;

use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Site\MatchController\GetIndexRequest;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MatchController extends BaseWebController
{
    public function index(GetIndexRequest $request): View
    {
        $seasonId = $request->seasonId();
        $seasons = Season::orderByDesc('start_date')->get();

        $query = FootballMatch::with(['season', 'playerOfTheMatch'])
            ->with(['players' => function ($query) {
                $query->orderBy('team')
                    ->orderBy('played', 'desc')
                    ->orderBy('reserve');
            }]);

        if ($seasonId && $seasonId !== 'all') {
            $query->where('season_id', $seasonId);
        }

        $matches = $query->orderByDesc('match_date')
            ->paginate(12);

        return view('matches.index')->with([
            'matches' => $matches,
            'seasons' => $seasons,
            'selectedSeason' => $seasonId ?? 'all',
        ]);
    }

    public function show(FootballMatch $match): View
    {
        $match->load(['season', 'playerOfTheMatch', 'players' => function ($query) {
            $query->orderBy('team')
                ->orderBy('played', 'desc')
                ->orderBy('reserve');
        }]);

        /** @var Collection<int, Player> $squad */
        $squad = $match->players;

        $goalScorers = $squad
            ->filter(fn (Player $player) => $player->pivot->goals > 0)
            ->sortByDesc(fn (Player $player) => $player->pivot->goals);
        $assistProviders = $squad
            ->filter(fn (Player $player) => $player->pivot->assists > 0)
            ->sortByDesc(fn (Player $player) => $player->pivot->assists);
        $playedPlayers = $squad
            ->filter(fn (Player $player) => $player->pivot->played == 1)
            ->groupBy(fn (Player $player): string => (string) $player->pivot->team);
        $reservePlayers = $squad->filter(fn (Player $player) => $player->pivot->reserve == 1);

        return view('matches.show')->with([
            'match' => $match,
            'goalScorers' => $goalScorers,
            'assistProviders' => $assistProviders,
            'playedPlayers' => $playedPlayers,
            'reservePlayers' => $reservePlayers,
        ]);
    }
}
