<?php

namespace App\Http\Controllers\Web\Site;

use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Site\LeaderboardController\GetIndexRequest;
use App\Http\Requests\Web\Site\LeaderboardController\GetStatRequest;
use App\Models\Season;
use App\Services\Leaderboard\LeaderboardService;
use App\Support\LeaderboardColumns;
use App\Support\SeasonFilter;
use Illuminate\View\View;

class LeaderboardController extends BaseWebController
{
    /**
     * Show the leaderboard page.
     */
    public function index(GetIndexRequest $request, LeaderboardService $leaderboard): View
    {
        $season = $request->seasonId() ?? Season::orderByDesc('start_date')->first()?->id;
        $seasons = Season::orderByDesc('start_date')->get();
        $seasonItems = collect([['value' => 'all', 'label' => 'All Seasons']])
            ->merge($seasons->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name]))
            ->values();
        $selectedSeason = $request->seasonId() ?? $season;
        // Top 5 for each stat
        $seasonId = SeasonFilter::fromInput($season);
        $stats = [
            'goals' => $leaderboard->forStat('goals', $seasonId, 5),
            'assists' => $leaderboard->forStat('assists', $seasonId, 5),
            'goal_involvements' => $leaderboard->forStat('goal_involvements', $seasonId, 5),
            'matches_played' => $leaderboard->forStat('matches_played', $seasonId, 5),
            'team_goals_for' => $leaderboard->forStat('team_goals_for', $seasonId, 5),
            'goal_difference' => $leaderboard->forStat('goal_difference', $seasonId, 5),
            'player_of_match' => $leaderboard->forStat('player_of_match', $seasonId, 5),
        ];

        return view('public.leaderboard', compact('stats', 'season', 'seasons', 'seasonItems', 'selectedSeason'));
    }

    /**
     * Show the leaderboard for a specific stat.
     *
     * @param  string  $stat
     */
    public function stat(GetStatRequest $request, LeaderboardService $leaderboard, $stat): View
    {
        $season = $request->seasonId() ?? Season::orderByDesc('start_date')->first()?->id;
        $seasons = Season::orderByDesc('start_date')->get();
        $seasonItems = collect([['value' => 'all', 'label' => 'All Seasons']])
            ->merge($seasons->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name]))
            ->values();
        $selectedSeason = $request->seasonId() ?? $season;
        $statOptions = [
            'goals' => 'Goals',
            'assists' => 'Assists',
            'goal_involvements' => 'Goal Involvements',
            'team_goals_for' => 'Team Goals For',
            'matches_played' => 'Matches Played',
            'goal_difference' => 'Goal Difference',
            'player_of_match' => 'Player of the Match',
        ];

        $statItems = collect($statOptions)->map(function ($label, $key) use ($season) {
            return ['value' => $key, 'label' => $label, 'action' => route('leaderboard.stat', $key).'?season_id='.($season ?? '')];
        })->values();
        $players = $leaderboard->forStat($stat, SeasonFilter::fromInput($season));
        $columns = LeaderboardColumns::forStat($stat);

        return view('public.leaderboard_stat', compact(
            'players',
            'stat',
            'season',
            'seasons',
            'columns',
            'statOptions',
            'seasonItems',
            'selectedSeason',
            'statItems'
        ));
    }
}
