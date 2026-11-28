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
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/matches', [MatchController::class, 'index'])->name('matches.index');
Route::get('/matches/{match}', [MatchController::class, 'show'])->name('matches.show');
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
Route::get('/leaderboard/{stat}', [LeaderboardController::class, 'stat'])->name('leaderboard.stat');
Route::get('/league-table', [LeagueTableController::class, 'index'])->name('league.table');
Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
Route::get('/players/{id}', [PlayerController::class, 'show'])->name('players.show');

Route::middleware(['auth:admin', 'admin.only'])->group(function () {
    Route::get('/admin', function () {
        return redirect(route('admin.weekly_draw'));
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/players', [AdminPlayerController::class, 'index'])->name('players.index');
        Route::get('/players/create', [AdminPlayerController::class, 'create'])->name('players.create');
        Route::post('/players', [AdminPlayerController::class, 'store'])->name('players.store');
        Route::post('/players/reset-missed', [AdminPlayerController::class, 'resetMissed'])->name('players.reset_missed');
        Route::get('/players/{player}/edit', [AdminPlayerController::class, 'edit'])->name('players.edit');
        Route::put('/players/{player}', [AdminPlayerController::class, 'update'])->name('players.update');
        Route::delete('/players/{player}', [AdminPlayerController::class, 'destroy'])->name('players.destroy');

        Route::prefix('matches')->name('matches.')->group(function () {
            Route::get('/', [AdminMatchController::class, 'index'])->name('index');
            Route::get('/{match}/edit', [AdminMatchController::class, 'edit'])->name('edit');
            Route::put('/{match}', [AdminMatchController::class, 'update'])->name('update');
            Route::delete('/{match}', [AdminMatchController::class, 'destroy'])->name('destroy');
        });
    });

    Route::get('/weekly_draw', [WeeklyDrawController::class, 'show'])->name('admin.weekly_draw');
    Route::post('/weekly_draw', [WeeklyDrawController::class, 'store'])->name('admin.weekly_draw.store');
    Route::get('/stats_inputter', [StatsInputterController::class, 'create'])->name('admin.stats_inputter');
    Route::post('/stats_inputter', [StatsInputterController::class, 'store'])->name('admin.stats_inputter.store');
    Route::get('/add_players', [AdminPlayerController::class, 'create'])->name('admin.add_players');
    Route::post('/add_players', [AdminPlayerController::class, 'store'])->name('admin.add_players.store');
    Route::get('/new_season', [AdminSeasonController::class, 'create'])->name('admin.new_season');
    Route::post('/new_season', [AdminSeasonController::class, 'store'])->name('admin.new_season.create');
    Route::get('/match_played', [AdminMatchController::class, 'create'])->name('admin.match_played');
    Route::post('/match_played', [AdminMatchController::class, 'store'])->name('admin.match_played.store');
});

Route::get('/admin/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])->name('admin.login.store');
Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');

require __DIR__.'/auth.php';
