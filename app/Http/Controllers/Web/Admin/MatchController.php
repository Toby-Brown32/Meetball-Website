<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Matches\CreateMatchAction;
use App\Actions\Matches\DeleteMatchAction;
use App\Actions\Matches\UpdateMatchAction;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\MatchController\GetIndexRequest;
use App\Http\Requests\Web\Admin\MatchController\PostStoreRequest;
use App\Http\Requests\Web\Admin\MatchController\PutUpdateRequest;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MatchController extends BaseWebController
{
    public function index(GetIndexRequest $request): View
    {
        $seasonId = $request->seasonId();
        $matches = FootballMatch::with('season')
            ->withCount('players')
            ->when($seasonId, fn ($q) => $q->where('season_id', $seasonId))
            ->orderByDesc('match_date')
            ->get();

        $seasons = Season::orderByDesc('created_at')->get();

        return view('admin.matches.index', compact('matches', 'seasons', 'seasonId'));
    }

    public function create(): View
    {
        $seasons = Season::all();
        $players = Player::all();

        return view('admin.match_played', compact('seasons', 'players'));
    }

    public function store(PostStoreRequest $request): RedirectResponse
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

    public function edit(FootballMatch $match): View
    {
        $match->load('season');
        $players = Player::orderBy('surname')->orderBy('forename')->get();

        $matchPlayers = DB::table('match_player')
            ->where('match_id', $match->id)
            ->get()
            ->keyBy('player_id');

        $players->each(fn (Player $player) => $player->setRelation('appearance', $matchPlayers[$player->id] ?? null));

        $isLemonsMatch = $match->lemon_goals !== null || ($match->bleu_goals === null && $matchPlayers->contains('team', 'Lemons'));
        $currentOpponent = $match->green_goals !== null ? 'Greens' : ($isLemonsMatch ? 'Lemons' : 'Les Bleus');
        $currentOpponentGoals = $match->green_goals !== null ? $match->green_goals : ($match->lemon_goals !== null ? $match->lemon_goals : ($match->bleu_goals ?? 0));

        return view('admin.matches.edit', compact('match', 'players', 'matchPlayers', 'currentOpponent', 'currentOpponentGoals'));
    }

    public function update(PutUpdateRequest $request, FootballMatch $match): RedirectResponse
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

    public function destroy(FootballMatch $match): RedirectResponse
    {
        DeleteMatchAction::run(match: $match);

        return redirect()->route('admin.matches.index')->with('success', 'Match deleted successfully');
    }
}
