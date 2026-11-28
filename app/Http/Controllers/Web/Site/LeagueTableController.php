<?php

namespace App\Http\Controllers\Web\Site;

use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Site\LeagueTableController\GetIndexRequest;
use App\Models\Season;
use App\Services\LeagueTable\LeagueTableService;
use App\Support\LeagueTableColumns;
use App\Support\SeasonFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeagueTableController extends BaseWebController
{
    /**
     * Show the league table page.
     */
    public function index(GetIndexRequest $request, LeagueTableService $leagueTable): View
    {
        $season = $request->seasonId() ?? Season::orderByDesc('start_date')->first()?->id;
        $seasons = Season::orderByDesc('start_date')->get();
        $type = $request->type();

        if ($type === 'players') {
            return $this->playersLeagueTable($request, $season, $seasons, $leagueTable);
        }

        $table = $leagueTable->teamTable(SeasonFilter::fromInput($season));

        $columns = LeagueTableColumns::for(false);

        return view('public.league_table', compact('table', 'season', 'seasons', 'type', 'columns'));
    }

    /**
     * Show the players league table page.
     *
     * @param  int  $season
     * @param  \Illuminate\Support\Collection  $seasons
     */
    private function playersLeagueTable(Request $request, $season, $seasons, LeagueTableService $leagueTable): View
    {
        $table = $leagueTable->playerTable(SeasonFilter::fromInput($season));

        $columns = LeagueTableColumns::for(true);

        return view('public.players_league_table', compact('table', 'season', 'seasons', 'columns'));
    }
}
