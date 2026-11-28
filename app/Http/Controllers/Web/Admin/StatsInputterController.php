<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Matches\StoreMatchPlayerStatsAction;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\StatsInputterController\PostStoreRequest;
use App\Models\FootballMatch;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StatsInputterController extends BaseWebController
{
    public function create(): View
    {
        $matches = FootballMatch::with('season')->orderBy('match_date', 'desc')->get();
        $players = Player::orderBy('forename')->orderBy('surname')->get();

        return view('admin.stats_inputter', compact('matches', 'players'));
    }

    public function store(PostStoreRequest $request): RedirectResponse
    {
        StoreMatchPlayerStatsAction::run(
            match: FootballMatch::findOrFail($request->matchId()),
            players: $request->players(),
            selected: $request->selected(),
        );

        return redirect()->back()->with('success', 'Match player stats saved successfully');
    }
}
