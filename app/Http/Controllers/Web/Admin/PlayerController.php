<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Player\CreatePlayerAction;
use App\Actions\Player\DeletePlayerAction;
use App\Actions\Player\ResetMissedGamesAction;
use App\Actions\Player\UpdatePlayerAction;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\PlayerController\PostStoreRequest;
use App\Http\Requests\Web\Admin\PlayerController\PutUpdateRequest;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayerController extends BaseWebController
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

    public function store(PostStoreRequest $request): RedirectResponse
    {
        CreatePlayerAction::run(
            forename: $request->forename(),
            surname: $request->surname(),
            nickname: $request->nickname(),
            playerLevel: $request->playerLevel(),
            missedGames: $request->missedGames(),
        );

        return redirect()->route('admin.players.index')->with('success', 'Player added successfully');
    }

    public function edit(Player $player): View
    {
        return view('admin.players.edit', compact('player'));
    }

    public function update(PutUpdateRequest $request, Player $player): RedirectResponse
    {
        UpdatePlayerAction::run(
            player: $player,
            forename: $request->forename(),
            surname: $request->surname(),
            nickname: $request->nickname(),
            playerLevel: $request->playerLevel(),
            missedGames: $request->missedGames($player->missed_games),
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
