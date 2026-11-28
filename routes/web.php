<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Web\Admin\MatchController as AdminMatchController;
use App\Http\Controllers\Web\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Web\Admin\SeasonController as AdminSeasonController;
use App\Http\Controllers\Web\Admin\StatsInputterController;
use App\Http\Controllers\Web\Admin\WeeklyDrawController;
use App\Http\Controllers\Web\Site\DashboardController;
use App\Http\Controllers\Web\Site\LeaderboardController;
use App\Http\Controllers\Web\Site\LeagueTableController;
use App\Http\Controllers\Web\Site\MatchController;
use App\Http\Controllers\Web\Site\PlayerController;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/matches', [MatchController::class, 'index'])->name('matches.index');
Route::get('/matches/{match}', [MatchController::class, 'show'])->name('matches.show');
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
Route::get('/leaderboard/{stat}', [LeaderboardController::class, 'stat'])->name('leaderboard.stat');
Route::get('/league-table', [LeagueTableController::class, 'index'])->name('league.table');
Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
Route::get('/players/{id}', [PlayerController::class, 'show'])->name('players.show');

Route::middleware('auth')->group(function () {
    Route::get('/admin', function () {
        return redirect(route('admin.weekly_draw'));
    })->can('draw', Player::class);

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/players', [AdminPlayerController::class, 'index'])->name('players.index')->can('viewAny', Player::class);
        Route::get('/players/create', [AdminPlayerController::class, 'create'])->name('players.create')->can('create', Player::class);
        Route::post('/players', [AdminPlayerController::class, 'store'])->name('players.store')->can('create', Player::class);
        Route::post('/players/reset-missed', [AdminPlayerController::class, 'resetMissed'])->name('players.reset_missed')->can('resetMissedGames', Player::class);
        Route::get('/players/{player}/edit', [AdminPlayerController::class, 'edit'])->name('players.edit')->can('update', 'player');
        Route::put('/players/{player}', [AdminPlayerController::class, 'update'])->name('players.update')->can('update', 'player');
        Route::delete('/players/{player}', [AdminPlayerController::class, 'destroy'])->name('players.destroy')->can('delete', 'player');

        Route::prefix('matches')->name('matches.')->group(function () {
            Route::get('/', [AdminMatchController::class, 'index'])->name('index')->can('viewAny', FootballMatch::class);
            Route::get('/{match}/edit', [AdminMatchController::class, 'edit'])->name('edit')->can('update', 'match');
            Route::put('/{match}', [AdminMatchController::class, 'update'])->name('update')->can('update', 'match');
            Route::delete('/{match}', [AdminMatchController::class, 'destroy'])->name('destroy')->can('delete', 'match');
        });
    });

    Route::get('/weekly_draw', [WeeklyDrawController::class, 'show'])->name('admin.weekly_draw')->can('draw', Player::class);
    Route::post('/weekly_draw', [WeeklyDrawController::class, 'store'])->name('admin.weekly_draw.store')->can('draw', Player::class);
    Route::put('/weekly_draw/lineup', [WeeklyDrawController::class, 'updateLineup'])->name('admin.weekly_draw.lineup')->can('draw', Player::class);
    Route::post('/weekly_draw/finalise', [WeeklyDrawController::class, 'finalise'])->name('admin.weekly_draw.finalise')->can('create', FootballMatch::class);
    Route::get('/stats_inputter', [StatsInputterController::class, 'create'])->name('admin.stats_inputter')->can('inputStats', FootballMatch::class);
    Route::post('/stats_inputter', [StatsInputterController::class, 'store'])->name('admin.stats_inputter.store')->can('inputStats', FootballMatch::class);
    Route::get('/add_players', [AdminPlayerController::class, 'create'])->name('admin.add_players')->can('create', Player::class);
    Route::post('/add_players', [AdminPlayerController::class, 'store'])->name('admin.add_players.store')->can('create', Player::class);
    Route::get('/new_season', [AdminSeasonController::class, 'create'])->name('admin.new_season')->can('create', Season::class);
    Route::post('/new_season', [AdminSeasonController::class, 'store'])->name('admin.new_season.create')->can('create', Season::class);
    Route::get('/match_played', [AdminMatchController::class, 'create'])->name('admin.match_played')->can('create', FootballMatch::class);
    Route::post('/match_played', [AdminMatchController::class, 'store'])->name('admin.match_played.store')->can('create', FootballMatch::class);
});

Route::get('/admin/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])->name('admin.login.store');
Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');

require __DIR__.'/auth.php';
