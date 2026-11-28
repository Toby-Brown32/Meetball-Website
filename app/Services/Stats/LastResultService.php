<?php

namespace App\Services\Stats;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\Player;
use Illuminate\Support\Collection;

class LastResultService
{
    /**
     * @return array{match: FootballMatch, sides: list<array{team: TeamsEnum, goals: int, scorers: list<array{name: string, goals: int}>}>, playerOfMatch: string|null}|null
     */
    public function latest(): ?array
    {
        $match = FootballMatch::query()
            ->whereNotNull('salmon_goals')
            ->with(['playerOfTheMatch', 'players'])
            ->orderByDesc('match_date')
            ->orderByDesc('id')
            ->first();

        if ($match === null) {
            return null;
        }

        [$opponent, $opponentGoals] = match (true) {
            $match->green_goals !== null => [TeamsEnum::GREENS, $match->green_goals],
            $match->lemon_goals !== null => [TeamsEnum::LEMONS, $match->lemon_goals],
            default => [TeamsEnum::LES_BLEUS, $match->bleu_goals ?? 0],
        };

        return [
            'match' => $match,
            'sides' => [
                $this->side($match, TeamsEnum::SALMONS, (int) $match->salmon_goals),
                $this->side($match, $opponent, (int) $opponentGoals),
            ],
            'playerOfMatch' => $match->playerOfTheMatch === null ? null : $this->nameOf($match->playerOfTheMatch),
        ];
    }

    /**
     * @return array{team: TeamsEnum, goals: int, scorers: list<array{name: string, goals: int}>}
     */
    private function side(FootballMatch $match, TeamsEnum $team, int $goals): array
    {
        /** @var Collection<int, Player> $squad */
        $squad = $match->players;

        $scorers = $squad
            ->filter(fn (Player $player) => $player->pivot->team === $team->value && $player->pivot->goals > 0)
            ->sortBy([
                fn (Player $a, Player $b) => $b->pivot->goals <=> $a->pivot->goals,
                fn (Player $a, Player $b) => $this->nameOf($a) <=> $this->nameOf($b),
            ])
            ->map(fn (Player $player) => ['name' => $this->nameOf($player), 'goals' => (int) $player->pivot->goals])
            ->all();

        return ['team' => $team, 'goals' => $goals, 'scorers' => array_values($scorers)];
    }

    private function nameOf(Player $player): string
    {
        return trim($player->forename.' '.$player->surname);
    }
}
