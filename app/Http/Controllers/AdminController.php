<?php

namespace App\Http\Controllers;

use App\Actions\Matches\CreateMatchAction;
use App\Actions\Matches\DeleteMatchAction;
use App\Actions\Matches\StoreMatchPlayerStatsAction;
use App\Actions\Matches\UpdateMatchAction;
use App\Actions\Season\CreateSeasonAction;
use App\Http\Requests\Web\Admin\MatchController\GetIndexRequest as MatchGetIndexRequest;
use App\Http\Requests\Web\Admin\MatchController\PostStoreRequest as MatchPostStoreRequest;
use App\Http\Requests\Web\Admin\MatchController\PutUpdateRequest as MatchPutUpdateRequest;
use App\Http\Requests\Web\Admin\SeasonController\PostStoreRequest as SeasonPostStoreRequest;
use App\Http\Requests\Web\Admin\StatsInputterController\PostStoreRequest as StatsInputterPostStoreRequest;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use App\Services\Draw\DrawTeamsService;
use App\Services\Draw\GuaranteedPlayersService;
use App\Services\Draw\WeeklyDrawOutputService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Controller for admin functionalities.
 */
class AdminController extends Controller
{
    /**
     * Show the weekly draw page and handle team drawing.
     *
     * @return \Illuminate\View\View
     */
    public function weeklyDraw(
        Request $request,
        GuaranteedPlayersService $guaranteedPlayers,
        DrawTeamsService $drawTeams,
        WeeklyDrawOutputService $weeklyDrawOutputService,
    ) {
        $players = \App\Models\Player::orderBy('surname')->orderBy('forename')->get();
        $teams = null;
        $weeklyDrawOutput = null;
        $selected = $request->input('players', []);
        $redraw = $request->input('redraw', false);

        $mostRecentMatch = FootballMatch::orderByDesc('match_date')->first();
        $nextGameDate = $mostRecentMatch?->match_date
            ? Carbon::parse($mostRecentMatch->match_date)->addDays(7)
            : Carbon::now()->next(Carbon::THURSDAY);

        if ($request->isMethod('post') && count($selected) > 0) {
            $selectedPlayers = $players->whereIn('id', $selected)->values();
            $offset = $redraw ? rand(0, $selectedPlayers->count() - 1) : 0;
            $selectedPlayers = $selectedPlayers->slice($offset)->concat($selectedPlayers->slice(0, $offset))->values();
            $teams = $this->drawBalancedTeams($selectedPlayers, $guaranteedPlayers, $drawTeams);
            $weeklyDrawOutput = $weeklyDrawOutputService->format($teams, $nextGameDate);
        }

        return view('admin.weekly_draw', compact('players', 'teams', 'selected', 'nextGameDate', 'weeklyDrawOutput'));
    }

    /**
     * @param  Collection<int, Player>  $players
     * @return array<string, mixed>
     */
    private function drawBalancedTeams(Collection $players, GuaranteedPlayersService $guaranteedPlayers, DrawTeamsService $drawTeams): array
    {
        $result = $guaranteedPlayers->split($players);

        $teams = $drawTeams->draw($result['drawn']);
        $teams['reserves'] = $result['reserves'];
        $teams['guaranteed'] = $result['guaranteed'];

        return $teams;
    }

    /**
     * Show the stats inputter page.
     *
     * @return \Illuminate\View\View
     */
    public function statsInputter()
    {
        $matches = FootballMatch::with('season')->orderBy('match_date', 'desc')->get();
        $players = Player::orderBy('forename')->orderBy('surname')->get();

        return view('admin.stats_inputter', compact('matches', 'players'));
    }

    /**
     * Store match player stats.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeMatchPlayerStats(StatsInputterPostStoreRequest $request)
    {
        StoreMatchPlayerStatsAction::run(
            match: FootballMatch::findOrFail($request->matchId()),
            players: $request->players(),
            selected: $request->selected(),
        );

        return redirect()->back()->with('success', 'Match player stats saved successfully');
    }

    /**
     * Show the new season page.
     *
     * @return \Illuminate\View\View
     */
    public function newSeason()
    {
        return view('admin.new_season');
    }

    /**
     * Create a new season.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function createSeason(SeasonPostStoreRequest $request)
    {
        CreateSeasonAction::run(
            name: $request->seasonName(),
            startDate: $request->startDate(),
            endDate: $request->endDate(),
        );

        return redirect()->back()->with('success', 'Season created successfully');
    }

    /**
     * Show the match played page.
     *
     * @return \Illuminate\View\View
     */
    public function matchPlayed()
    {
        $seasons = Season::all();
        $players = Player::all();

        return view('admin.match_played', compact('seasons', 'players'));
    }

    /**
     * Store a new match.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeMatch(MatchPostStoreRequest $request)
    {
        CreateMatchAction::run(
            seasonId: $request->seasonId(),
            matchDate: $request->matchDate(),
            salmonGoals: $request->salmonGoals(),
            bleuGoals: $request->bleuGoals(),
            lemonGoals: $request->lemonGoals(),
            greenGoals: $request->greenGoals(),
            playerOfMatchId: $request->playerOfMatchId(),
        );

        return redirect()->back()->with('success', 'Match added successfully');
    }

    /**
     * Show all matches with season filtering.
     *
     * @return \Illuminate\View\View
     */
    public function matchesIndex(MatchGetIndexRequest $request)
    {
        $seasonId = $request->seasonId();
        $matches = FootballMatch::with('season')
            ->when($seasonId, fn ($q) => $q->where('season_id', $seasonId))
            ->orderByDesc('match_date')
            ->get();

        $seasons = Season::orderByDesc('created_at')->get();

        return view('admin.matches.index', compact('matches', 'seasons', 'seasonId'));
    }

    /**
     * Show and edit a specific match with all player stats.
     *
     * @return \Illuminate\View\View
     */
    public function editMatch(FootballMatch $match)
    {
        $match->load('season');
        $players = Player::orderBy('surname')->orderBy('forename')->get();

        $matchPlayers = \DB::table('match_player')
            ->where('match_id', $match->id)
            ->get()
            ->keyBy('player_id');

        return view('admin.matches.edit', compact('match', 'players', 'matchPlayers'));
    }

    /**
     * Update match player stats for a specific match.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateMatch(MatchPutUpdateRequest $request, FootballMatch $match)
    {
        UpdateMatchAction::run(
            match: $match,
            opponent: $request->opponent(),
            salmonGoals: $request->salmonGoals(),
            opponentGoals: $request->opponentGoals(),
            playerOfMatchId: $request->playerOfMatchId(),
            players: $request->players(),
            selected: $request->selected(),
        );

        return redirect()->route('admin.matches.index')->with('success', 'Match updated successfully');
    }

    /**
     * Delete a match and its player stats.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyMatch(FootballMatch $match)
    {
        DeleteMatchAction::run(match: $match);

        return redirect()->route('admin.matches.index')->with('success', 'Match deleted successfully');
    }
}
