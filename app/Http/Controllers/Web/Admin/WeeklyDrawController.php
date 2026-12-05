<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Draw\FinalisePlannedGameAction;
use App\Actions\Draw\SavePlannedGameAction;
use App\Actions\Draw\UpdatePlannedGameDateAction;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\WeeklyDrawController\GetShowRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PostFinaliseRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PostStoreRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PutUpdateDateRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PutUpdateLineupRequest;
use App\Models\Player;
use App\Models\Season;
use App\Services\Draw\PlannedGameService;
use App\Services\Draw\WeeklyDrawOutputService;
use App\Services\Draw\WeeklyDrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WeeklyDrawController extends BaseWebController
{
    public function show(GetShowRequest $request, WeeklyDrawService $weeklyDraw, PlannedGameService $plannedGames, WeeklyDrawOutputService $weeklyDrawOutputService): View
    {
        $players = Player::orderBy('forename')->orderBy('surname')->get();
        $game = $plannedGames->openGame();
        $gameDate = $game->game_on ?? $weeklyDraw->nextGameDate();
        $teams = $game ? $plannedGames->lineup($game) : null;
        $outPlayers = $game ? $plannedGames->playersOutOfLineup($game) : collect();
        $weeklyDrawOutput = $teams ? $weeklyDrawOutputService->format($teams, $gameDate) : null;
        $selected = $request->selected() ?: ($game ? $plannedGames->playerIds($game) : []);

        $seasons = Season::orderByDesc('start_date')->get();
        $finaliseSeasonId = $plannedGames->seasonFor($gameDate)?->id;

        return view('admin.weekly_draw', compact('players', 'game', 'teams', 'selected', 'gameDate', 'weeklyDrawOutput', 'outPlayers', 'seasons', 'finaliseSeasonId'));
    }

    public function store(PostStoreRequest $request, WeeklyDrawService $weeklyDraw, PlannedGameService $plannedGames): RedirectResponse
    {
        $selected = $request->selected();

        if (count($selected) === 0) {
            return redirect()->route('admin.weekly_draw');
        }

        $players = Player::orderBy('surname')->orderBy('forename')->get();
        $teams = $weeklyDraw->draw($players, $selected, $request->redraw());
        $lineup = $weeklyDraw->lineupIds($teams);

        SavePlannedGameAction::run(
            gameOn: $plannedGames->openGame()->game_on ?? $request->gameOn() ?? $weeklyDraw->nextGameDate(),
            salmons: $lineup['salmons'],
            lemons: $lineup['lemons'],
            reserves: $lineup['reserves'],
            reasons: $weeklyDraw->reasonsByPlayer($teams),
        );

        return redirect()->route('admin.weekly_draw')->with('success', 'Teams drawn and saved');
    }

    public function updateDate(PutUpdateDateRequest $request, PlannedGameService $plannedGames): RedirectResponse
    {
        $game = $plannedGames->openGame();

        if ($game === null) {
            return redirect()->route('admin.weekly_draw')->with('error', 'There are no drawn teams to change the date of.');
        }

        UpdatePlannedGameDateAction::run(plannedGame: $game, gameOn: $request->gameOn());

        return redirect()->route('admin.weekly_draw')->with('success', 'Game date changed');
    }

    public function updateLineup(PutUpdateLineupRequest $request, WeeklyDrawService $weeklyDraw, PlannedGameService $plannedGames, WeeklyDrawOutputService $weeklyDrawOutputService): JsonResponse
    {
        $gameDate = $plannedGames->openGame()->game_on ?? $weeklyDraw->nextGameDate();

        $game = SavePlannedGameAction::run(
            gameOn: $gameDate,
            salmons: $request->salmons(),
            lemons: $request->lemons(),
            reserves: $request->reserves(),
        );

        return response()->json(['output' => $weeklyDrawOutputService->format($plannedGames->lineup($game), $gameDate)]);
    }

    public function finalise(PostFinaliseRequest $request, PlannedGameService $plannedGames): RedirectResponse
    {
        $game = $plannedGames->openGame();

        if (! $plannedGames->canFinalise($game)) {
            return redirect()->route('admin.weekly_draw')->with('error', 'There is no saved lineup to turn into a match.');
        }

        $match = FinalisePlannedGameAction::run(game: $game, seasonId: $request->seasonId());

        return redirect()->route('admin.matches.edit', $match)->with('success', 'Lineup saved as the match. Enter the score, goals and assists.');
    }
}
