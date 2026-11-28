<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Player\CreatePlayerAction;
use App\Actions\Player\DeletePlayerAction;
use App\Actions\Player\ResetMissedGamesAction;
use App\Actions\Player\UpdatePlayerAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlayerRequest;
use App\Http\Requests\Admin\UpdatePlayerRequest;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPlayerController extends Controller
{
    public function index(): View
    {
        $players = Player::query()
            ->orderBy('surname')
            ->orderBy('forename')
            ->get();

        return view('admin.players.index', compact('players'));
    }

    public function create(): View
    {
        return view('admin.players.create');
    }

    public function store(StorePlayerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['nickname'] = $validated['nickname'] ?: null;
        $validated['missed_games'] = isset($validated['missed_games']) ? (int) $validated['missed_games'] : 0;

        CreatePlayerAction::run(
            forename: $validated['forename'],
            surname: $validated['surname'],
            nickname: $validated['nickname'],
            playerLevel: (int) $validated['player_level'],
            missedGames: $validated['missed_games'],
        );

        return redirect()->route('admin.players.index')->with('success', 'Player added successfully');
    }

    public function edit(Player $player): View
    {
        return view('admin.players.edit', compact('player'));
    }

    public function update(UpdatePlayerRequest $request, Player $player): RedirectResponse
    {
        $validated = $request->validated();
        $validated['nickname'] = $validated['nickname'] ?: null;
        $validated['missed_games'] = isset($validated['missed_games']) ? (int) $validated['missed_games'] : $player->missed_games;

        UpdatePlayerAction::run(
            player: $player,
            forename: $validated['forename'],
            surname: $validated['surname'],
            nickname: $validated['nickname'],
            playerLevel: (int) $validated['player_level'],
            missedGames: $validated['missed_games'],
        );

        return redirect()->route('admin.players.index')->with('success', 'Player updated successfully');
    }

    public function destroy(Player $player): RedirectResponse
    {
        if ($player->matches()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete a player with match history.');
        }

        DeletePlayerAction::run(player: $player);

        return redirect()->route('admin.players.index')->with('success', 'Player deleted successfully');
    }

    public function resetMissed(Request $request): RedirectResponse
    {
        ResetMissedGamesAction::run();

        return redirect()->route('admin.players.index')->with('success', 'Missed games reset to 0 for all players');
    }
}
