<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Draw\FinalisePlannedGameAction;
use App\Actions\Draw\SavePlannedGameAction;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\WeeklyDrawController\GetShowRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PostFinaliseRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PostStoreRequest;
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
        $players = Player::orderBy('surname')->orderBy('forename')->get();
        $nextGameDate = $weeklyDraw->nextGameDate();
        $game = $plannedGames->forGameOn($nextGameDate);
        $teams = $game ? $plannedGames->lineup($game) : null;
        $outPlayers = $game ? $plannedGames->playersOutOfLineup($game) : collect();
        $weeklyDrawOutput = $teams ? $weeklyDrawOutputService->format($teams, $nextGameDate) : null;
        $selected = $request->selected() ?: ($game ? $plannedGames->playerIds($game) : []);

        $seasons = Season::orderByDesc('start_date')->get();
        $finaliseSeasonId = $plannedGames->seasonFor($nextGameDate)?->id;

        return view('admin.weekly_draw', compact('players', 'teams', 'selected', 'nextGameDate', 'weeklyDrawOutput', 'outPlayers', 'seasons', 'finaliseSeasonId'));
    }

    public function store(PostStoreRequest $request, WeeklyDrawService $weeklyDraw): RedirectResponse
    {
        $selected = $request->selected();

        if (count($selected) === 0) {
            return redirect()->route('admin.weekly_draw');
        }

        $players = Player::orderBy('surname')->orderBy('forename')->get();
        $teams = $weeklyDraw->draw($players, $selected, $request->redraw());
        $lineup = $weeklyDraw->lineupIds($teams);

        SavePlannedGameAction::run(
            gameOn: $weeklyDraw->nextGameDate(),
            salmons: $lineup['salmons'],
            lemons: $lineup['lemons'],
            reserves: $lineup['reserves'],
            reasons: $weeklyDraw->reasonsByPlayer($teams),
        );

        return redirect()->route('admin.weekly_draw')->with('success', 'Teams drawn and saved');
    }

    public function updateLineup(PutUpdateLineupRequest $request, WeeklyDrawService $weeklyDraw, PlannedGameService $plannedGames, WeeklyDrawOutputService $weeklyDrawOutputService): JsonResponse
    {
        $nextGameDate = $weeklyDraw->nextGameDate();

        $game = SavePlannedGameAction::run(
            gameOn: $nextGameDate,
            salmons: $request->salmons(),
            lemons: $request->lemons(),
            reserves: $request->reserves(),
        );

        return response()->json(['output' => $weeklyDrawOutputService->format($plannedGames->lineup($game), $nextGameDate)]);
    }

    public function finalise(PostFinaliseRequest $request, WeeklyDrawService $weeklyDraw, PlannedGameService $plannedGames): RedirectResponse
    {
        $game = $plannedGames->forGameOn($weeklyDraw->nextGameDate());

        if (! $plannedGames->canFinalise($game)) {
            return redirect()->route('admin.weekly_draw')->with('error', 'There is no saved lineup to turn into a match.');
        }

        $match = FinalisePlannedGameAction::run(game: $game, seasonId: $request->seasonId());

        return redirect()->route('admin.matches.edit', $match)->with('success', 'Lineup saved as the match. Enter the score, goals and assists.');
    }
}
