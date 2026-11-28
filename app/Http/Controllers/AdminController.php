<?php

namespace App\Http\Controllers;

use App\Actions\Matches\CreateMatchAction;
use App\Actions\Season\CreateSeasonAction;
use App\Http\Requests\Admin\CreateSeasonRequest;
use App\Http\Requests\Admin\StoreMatchPlayerStatsRequest;
use App\Http\Requests\Admin\StoreMatchRequest;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use App\Services\Draw\DrawTeamsService;
use App\Services\Draw\GuaranteedPlayersService;
use App\Services\Draw\WeeklyDrawOutputService;
use App\Services\Stats\MatchPlayerStatsValidationService;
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
    public function storeMatchPlayerStats(StoreMatchPlayerStatsRequest $request, MatchPlayerStatsValidationService $statsValidation)
    {
        $validated = $request->validated();

        $matchId = $validated['match_id'];
        $players = $validated['players'] ?? [];
        $selected = $validated['selected'];

        $match = FootballMatch::find($matchId);

        [$inputErrors, $valid] = $statsValidation->validate(players: $players, selected: $selected);
        if (! $valid) {
            return redirect()->back()->withErrors(new \Illuminate\Support\MessageBag($inputErrors))->withInput();
        }

        $tickedPlayerOfMatchId = collect($selected)
            ->first(fn ($playerId) => ! empty($players[$playerId]['player_of_match']));
        $playerOfMatchId = $tickedPlayerOfMatchId ?? $match->player_of_match_id;

        foreach ($selected as $playerId) {
            $data = $players[$playerId] ?? [];
            $played = ! empty($data['played']);
            $reserve = ! empty($data['reserve']);
            $wasMissedThisMatch = $this->wasMissedThisMatch($matchId, $playerId);
            \DB::table('match_player')->updateOrInsert(
                [
                    'match_id' => $matchId,
                    'player_id' => $playerId,
                ],
                [
                    'team' => $data['team'] ?? null,
                    'played' => $played,
                    'reserve' => $reserve,
                    'goals' => $data['goals'] ?? 0,
                    'assists' => $data['assists'] ?? 0,
                    'player_of_match' => $playerOfMatchId !== null && (int) $playerOfMatchId === (int) $playerId,
                    'season_id' => $match->season_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $this->syncMissedGames($playerId, $wasMissedThisMatch, $reserve && ! $played);
        }

        if ($tickedPlayerOfMatchId !== null) {
            $match->player_of_match_id = $tickedPlayerOfMatchId;
            $match->save();
            \DB::table('match_player')
                ->where('match_id', $matchId)
                ->where('player_id', '!=', $tickedPlayerOfMatchId)
                ->update(['player_of_match' => false]);
        }

        return redirect()->back()->with('success', 'Match player stats saved successfully');
    }

    private function wasMissedThisMatch(int $matchId, int $playerId): bool
    {
        return \DB::table('match_player')
            ->where('match_id', $matchId)
            ->where('player_id', $playerId)
            ->where('reserve', 1)
            ->where('played', 0)
            ->exists();
    }

    private function syncMissedGames(int $playerId, bool $wasMissed, bool $isMissed): void
    {
        if ($isMissed && ! $wasMissed) {
            Player::where('id', $playerId)->increment('missed_games');
        } elseif ($wasMissed && ! $isMissed) {
            Player::where('id', $playerId)->where('missed_games', '>', 0)->decrement('missed_games');
        }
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
    public function createSeason(CreateSeasonRequest $request)
    {
        $validated = $request->validated();

        CreateSeasonAction::run(
            name: $validated['name'],
            startDate: $validated['start_date'],
            endDate: $validated['end_date'],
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
    public function storeMatch(StoreMatchRequest $request)
    {
        $validated = $request->validated();

        $nullableInt = fn (string $key): ?int => isset($validated[$key]) ? (int) $validated[$key] : null;

        CreateMatchAction::run(
            seasonId: (int) $validated['season_id'],
            matchDate: $validated['match_date'],
            salmonGoals: $nullableInt('salmon_goals'),
            bleuGoals: $nullableInt('bleu_goals'),
            lemonGoals: $nullableInt('lemon_goals'),
            greenGoals: $nullableInt('green_goals'),
            playerOfMatchId: $nullableInt('player_of_match_id'),
        );

        return redirect()->back()->with('success', 'Match added successfully');
    }

    /**
     * Show all matches with season filtering.
     *
     * @return \Illuminate\View\View
     */
    public function matchesIndex(Request $request)
    {
        $seasonId = $request->input('season_id');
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
    public function updateMatch(Request $request, FootballMatch $match)
    {
        $validated = $request->validate([
            'score' => 'required|array',
            'score.opponent' => 'required|in:Les Bleus,Lemons,Greens',
            'score.salmon_goals' => 'required|integer|min:0',
            'score.opponent_goals' => 'required|integer|min:0',
            'player_of_match_id' => 'nullable|integer|exists:players,id',
            'players' => 'array',
            'players.*' => 'array',
            'players.*.team' => 'nullable|string',
            'players.*.played' => 'nullable',
            'players.*.reserve' => 'nullable',
            'players.*.goals' => 'nullable|integer|min:0',
            'players.*.assists' => 'nullable|integer|min:0',
            'selected' => 'array',
        ]);

        $players = $validated['players'] ?? [];
        $selected = $validated['selected'] ?? [];
        $playerOfMatchId = $validated['player_of_match_id'] ?? null;

        if ($playerOfMatchId && ! in_array($playerOfMatchId, $selected)) {
            $playerOfMatchId = null;
        }

        $match->salmon_goals = $validated['score']['salmon_goals'];
        if ($validated['score']['opponent'] === 'Lemons') {
            $match->lemon_goals = $validated['score']['opponent_goals'];
            $match->bleu_goals = null;
            $match->green_goals = null;
        } elseif ($validated['score']['opponent'] === 'Greens') {
            $match->green_goals = $validated['score']['opponent_goals'];
            $match->bleu_goals = null;
            $match->lemon_goals = null;
        } else {
            $match->bleu_goals = $validated['score']['opponent_goals'];
            $match->lemon_goals = null;
            $match->green_goals = null;
        }
        $match->player_of_match_id = $playerOfMatchId;
        $match->save();

        foreach ($selected as $playerId) {
            $data = $players[$playerId] ?? [];
            $played = ! empty($data['played']);
            $reserve = ! empty($data['reserve']);
            $wasMissedThisMatch = $this->wasMissedThisMatch($match->id, $playerId);

            \DB::table('match_player')->updateOrInsert(
                [
                    'match_id' => $match->id,
                    'player_id' => $playerId,
                ],
                [
                    'team' => $data['team'] ?? null,
                    'played' => $played,
                    'reserve' => $reserve,
                    'goals' => $data['goals'] ?? 0,
                    'assists' => $data['assists'] ?? 0,
                    'player_of_match' => $playerOfMatchId == $playerId,
                    'season_id' => $match->season_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $this->syncMissedGames($playerId, $wasMissedThisMatch, $reserve && ! $played);
        }

        // Remove players not in selected
        \DB::table('match_player')
            ->where('match_id', $match->id)
            ->whereNotIn('player_id', $selected)
            ->delete();

        return redirect()->route('admin.matches.index')->with('success', 'Match updated successfully');
    }

    /**
     * Delete a match and its player stats.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyMatch(FootballMatch $match)
    {
        \DB::table('match_player')->where('match_id', $match->id)->delete();
        $match->delete();

        return redirect()->route('admin.matches.index')->with('success', 'Match deleted successfully');
    }
}
