<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\WeeklyDrawController\GetShowRequest;
use App\Http\Requests\Web\Admin\WeeklyDrawController\PostStoreRequest;
use App\Models\Player;
use App\Services\Draw\WeeklyDrawOutputService;
use App\Services\Draw\WeeklyDrawService;
use Illuminate\View\View;

class WeeklyDrawController extends BaseWebController
{
    public function show(GetShowRequest $request, WeeklyDrawService $weeklyDraw): View
    {
        $players = Player::orderBy('surname')->orderBy('forename')->get();
        $teams = null;
        $weeklyDrawOutput = null;
        $selected = $request->selected();
        $nextGameDate = $weeklyDraw->nextGameDate();

        return view('admin.weekly_draw', compact('players', 'teams', 'selected', 'nextGameDate', 'weeklyDrawOutput'));
    }

    public function store(PostStoreRequest $request, WeeklyDrawService $weeklyDraw, WeeklyDrawOutputService $weeklyDrawOutputService): View
    {
        $players = Player::orderBy('surname')->orderBy('forename')->get();
        $teams = null;
        $weeklyDrawOutput = null;
        $selected = $request->selected();
        $nextGameDate = $weeklyDraw->nextGameDate();

        if (count($selected) > 0) {
            $teams = $weeklyDraw->draw($players, $selected, $request->redraw());
            $weeklyDrawOutput = $weeklyDrawOutputService->format($teams, $nextGameDate);
        }

        return view('admin.weekly_draw', compact('players', 'teams', 'selected', 'nextGameDate', 'weeklyDrawOutput'));
    }
}
