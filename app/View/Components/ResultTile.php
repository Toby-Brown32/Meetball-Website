<?php

namespace App\View\Components;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ResultTile extends Component
{
    public TeamsEnum $opponent;

    public int $salmonGoals;

    public int $opponentGoals;

    public int $splitPercent;

    public string $boltClipPath;

    public ?string $playerOfMatch;

    /**
     * @param  FootballMatch  $match  A match with its season, player of the match and players loaded.
     */
    public function __construct(public FootballMatch $match)
    {
        $this->opponent = $match->opponent();
        $this->salmonGoals = (int) $match->salmon_goals;
        $this->opponentGoals = $match->opponentGoals();

        $totalGoals = $this->salmonGoals + $this->opponentGoals;
        $salmonShare = $totalGoals === 0 ? 0.5 : $this->salmonGoals / $totalGoals;
        $this->splitPercent = (int) round(30 + $salmonShare * 40);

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
