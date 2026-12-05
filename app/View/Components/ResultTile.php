<?php

namespace App\View\Components;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ResultTile extends Component
{
    public TeamsEnum $homeTeam;

    public TeamsEnum $awayTeam;

    public int $homeGoals;

    public int $awayGoals;

    public int $splitPercent;

    public string $boltClipPath;

    public ?string $playerOfMatch;

    /**
     * @param  FootballMatch  $match  A match with its season, player of the match and players loaded.
     */
    public function __construct(public FootballMatch $match)
    {
        [$home, $away] = $match->sides();

        $this->homeTeam = $home['team'];
        $this->homeGoals = $home['goals'];
        $this->awayTeam = $away['team'];
        $this->awayGoals = $away['goals'];

        $totalGoals = $this->homeGoals + $this->awayGoals;
        $homeShare = $totalGoals === 0 ? 0.5 : $this->homeGoals / $totalGoals;
        $this->splitPercent = (int) round(30 + $homeShare * 40);

        $edge = $this->splitPercent;
        $this->boltClipPath = sprintf(
            'polygon(0 0, %d%% 0, %d%% 38%%, %d%% 52%%, %d%% 100%%, 0 100%%)',
            $edge + 5,
            $edge - 3,
            $edge + 5,
            $edge - 4,
        );

        $this->playerOfMatch = $match->playerOfTheMatch === null
            ? null
            : trim($match->playerOfTheMatch->forename.' '.$match->playerOfTheMatch->surname);
    }

    public function render(): View
    {
        return view('components.result-tile');
    }
}
