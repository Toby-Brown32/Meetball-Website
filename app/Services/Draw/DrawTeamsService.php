<?php

namespace App\Services\Draw;

use Illuminate\Support\Collection;

class DrawTeamsService
{
    /**
     * @param  Collection<int, mixed>  $drawn
     * @return array{A: array{players: Collection<int, mixed>, level: int|float}, B: array{players: Collection<int, mixed>, level: int|float}}
     */
    public function draw(Collection $drawn, int $maxTries = 1000): array
    {
        $count = $drawn->count();
        $half = (int) ceil($count / 2);

        $shuffled = $drawn->values();
        $teamA = $shuffled->slice(0, $half);
        $teamB = $shuffled->slice($half);
        $sumA = $teamA->sum('player_level');
        $sumB = $teamB->sum('player_level');

        for ($i = 0; $i < $maxTries; $i++) {
            $shuffled = $drawn->shuffle()->values();
            $teamA = $shuffled->slice(0, $half);
            $teamB = $shuffled->slice($half);
            $sumA = $teamA->sum('player_level');
            $sumB = $teamB->sum('player_level');

            if (abs($sumA - $sumB) <= 5) {
                return [
                    'A' => ['players' => $teamA, 'level' => $sumA],
                    'B' => ['players' => $teamB, 'level' => $sumB],
                ];
            }
        }

        return [
            'A' => ['players' => $teamA, 'level' => $sumA],
            'B' => ['players' => $teamB, 'level' => $sumB],
        ];
    }
}
