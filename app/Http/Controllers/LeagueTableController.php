<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\Site\LeagueTableController\GetIndexRequest;
use App\Models\Season;
use App\Services\LeagueTable\LeagueTableService;
use App\Support\LeagueTableColumns;
use App\Support\SeasonFilter;
use Illuminate\Http\Request;

class LeagueTableController extends Controller
{
    /**
     * Show the league table page.
     *
     * @return \Illuminate\View\View
     */
    public function index(GetIndexRequest $request, LeagueTableService $leagueTable)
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
     * @return \Illuminate\View\View
     */
    public function playersLeagueTable(Request $request, $season, $seasons, LeagueTableService $leagueTable)
    {
        $table = $leagueTable->playerTable(SeasonFilter::fromInput($season));

        $columns = LeagueTableColumns::for(true);

        return view('public.players_league_table', compact('table', 'season', 'seasons', 'columns'));
    }
}
