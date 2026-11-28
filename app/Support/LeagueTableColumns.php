<?php

namespace App\Support;

use App\Enums\TeamsEnum;

class LeagueTableColumns
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function for(bool $isPlayers): array
    {
        if ($isPlayers) {
            return [
                [
                    'label' => '#',
                    'key' => 'rank',
                    'align' => 'left',
                    'class' => 'w-16 font-semibold text-white/50',
                    'render' => function ($row, $i) {
                        return RankBadge::html($i);
                    },
                ],
                [
                    'label' => 'Player',
                    'key' => 'player',
                    'align' => 'left',
                    'class' => 'font-medium',
                    'render' => function ($row) {
                        if (isset($row['player_id'])) {
                            $url = route('players.show', $row['player_id']);
                            $name = e($row['player']);

                            return '<a href="'.$url.'" class="text-white hover:text-brand">'.$name.'</a>';
                        }

                        return e($row['player']);
                    },
                ],
                ['label' => 'Played', 'key' => 'played', 'align' => 'right'],
                ['label' => 'Wins', 'key' => 'wins', 'align' => 'right'],
                ['label' => 'Points', 'key' => 'points', 'align' => 'right', 'class' => 'font-bold'],
            ];
        }

        return [
            [
                'label' => 'Team',
                'key' => 'team',
                'align' => 'left',
                'class' => 'font-medium',
                'render' => function ($row) {
                    $team = (string) ($row['team'] ?? '');
                    $border = TeamsEnum::tryFrom($team)?->borderClasses() ?? 'border-white/40';

                    return '<span class="inline-flex items-center whitespace-nowrap rounded-full border-2 px-3 py-0.5 font-semibold '.$border.'">'.e($team).'</span>';
                },
            ],
            ['label' => 'Played', 'key' => 'played', 'align' => 'right'],
            ['label' => 'Won', 'key' => 'won', 'align' => 'right'],
            ['label' => 'Drawn', 'key' => 'drawn', 'align' => 'right', 'hideBelowLg' => true],
            ['label' => 'Lost', 'key' => 'lost', 'align' => 'right', 'hideBelowLg' => true],
            ['label' => 'GF', 'key' => 'gf', 'align' => 'right', 'hideBelowLg' => true],
            ['label' => 'GA', 'key' => 'ga', 'align' => 'right', 'hideBelowLg' => true],
            ['label' => 'GD', 'key' => 'gd', 'align' => 'right'],
            ['label' => 'Points', 'key' => 'points', 'align' => 'right', 'class' => 'font-bold'],
        ];
    }
}
