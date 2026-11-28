<?php

namespace App\Services\LeagueTable;

use Illuminate\Support\Facades\DB;

class LeagueTableService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function playerTable(?int $seasonId = null): array
    {
        $playersQuery = DB::table('players')
            ->join('match_player', function ($join) use ($seasonId) {
                $join->on('players.id', '=', 'match_player.player_id')
                    ->where('match_player.played', '=', 1);
                if ($seasonId !== null) {
                    $join->where('match_player.season_id', '=', $seasonId);
                }
            })
            ->select('players.id', 'players.forename', 'players.surname')
            ->distinct();
        $players = $playersQuery->get();

        $playerStats = [];
        foreach ($players as $player) {
            $playerStats[$player->id] = [
                'player_id' => $player->id,
                'player' => $player->forename.' '.$player->surname,
                'played' => 0,
                'wins' => 0,
                'points' => 0,
            ];
        }

        $matchesQuery = DB::table('matches');
        if ($seasonId !== null) {
            $matchesQuery->where('season_id', $seasonId);
        }
        $matches = $matchesQuery->get();

        $matchIds = $matches->pluck('id')->all();

        $teamColumns = [
            'Les Bleus' => 'bleu_goals',
            'Salmons' => 'salmon_goals',
            'Lemons' => 'lemon_goals',
            'Greens' => 'green_goals',
        ];

        $teamsWithScoreByMatch = [];
        $winningTeamsByMatch = [];
        $isDrawByMatch = [];
        foreach ($matches as $match) {
            $scores = [];
            foreach ($teamColumns as $teamName => $col) {
                if (isset($match->$col)) {
                    $scores[$teamName] = $match->$col;
                    $teamsWithScoreByMatch[$match->id][$teamName] = true;
                }
            }

            if (count($scores) < 2) {
                continue;
            }

            $maxScore = max($scores);
            $winningTeams = array_keys($scores, $maxScore, true);
            $winningTeamsByMatch[$match->id] = array_fill_keys($winningTeams, true);
            $isDrawByMatch[$match->id] = count($winningTeams) > 1;
        }

        $matchPlayers = DB::table('match_player')
            ->whereIn('match_id', $matchIds)
            ->when($seasonId !== null, fn ($q) => $q->where('season_id', $seasonId))
            ->where('played', 1)
            ->select('match_id', 'player_id', 'team')
            ->get();

        foreach ($matchPlayers as $mp) {
            if (! isset($playerStats[$mp->player_id])) {
                continue;
            }

            if (isset($teamsWithScoreByMatch[$mp->match_id][$mp->team])) {
                $playerStats[$mp->player_id]['played']++;
            }

            if (! isset($winningTeamsByMatch[$mp->match_id][$mp->team])) {
                continue;
            }

            if ($isDrawByMatch[$mp->match_id] ?? false) {
                $playerStats[$mp->player_id]['draws'] = ($playerStats[$mp->player_id]['draws'] ?? 0) + 1;
            } else {
                $playerStats[$mp->player_id]['wins']++;
            }
        }

        foreach ($playerStats as &$row) {
            $row['points'] = $row['wins'] * 3 + ($row['draws'] ?? 0);
        }
        unset($row);

        $table = array_values($playerStats);
        usort($table, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['wins'] !== $b['wins']) {
                return $b['wins'] <=> $a['wins'];
            }

            return $b['played'] <=> $a['played'];
        });

        return $table;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function teamTable(?int $seasonId = null): array
    {
        $teamColumns = [
            'bleu_goals' => 'Les Bleus',
            'salmon_goals' => 'Salmons',
            'lemon_goals' => 'Lemons',
            'green_goals' => 'Greens',
        ];

        $stats = [];
        $matchesQuery = DB::table('matches');
        if ($seasonId !== null) {
            $matchesQuery->where('season_id', $seasonId);
        }
        $matches = $matchesQuery->get();

        foreach ($matches as $match) {
            $teamsInMatch = [];
            foreach ($teamColumns as $col => $team) {
                if (isset($match->$col)) {
                    $teamsInMatch[] = [
                        'col' => $col,
                        'team' => $team,
                        'goals' => $match->$col,
                    ];
                }
            }

            $numTeams = count($teamsInMatch);
            for ($i = 0; $i < $numTeams; $i++) {
                for ($j = $i + 1; $j < $numTeams; $j++) {
                    $teamA = $teamsInMatch[$i]['team'];
                    $goalsA = $teamsInMatch[$i]['goals'];
                    $teamB = $teamsInMatch[$j]['team'];
                    $goalsB = $teamsInMatch[$j]['goals'];

                    if (! isset($stats[$teamA])) {
                        $stats[$teamA] = [
                            'team' => $teamA,
                            'played' => 0,
                            'won' => 0,
                            'drawn' => 0,
                            'lost' => 0,
                            'gf' => 0,
                            'ga' => 0,
                            'gd' => 0,
                            'points' => 0,
                        ];
                    }
                    $stats[$teamA]['played']++;
                    $stats[$teamA]['gf'] += $goalsA;
                    $stats[$teamA]['ga'] += $goalsB;
                    if ($goalsA > $goalsB) {
                        $stats[$teamA]['won']++;
                    } elseif ($goalsA < $goalsB) {
                        $stats[$teamA]['lost']++;
                    } else {
                        $stats[$teamA]['drawn']++;
                    }
                    if (! isset($stats[$teamB])) {
                        $stats[$teamB] = [
                            'team' => $teamB,
                            'played' => 0,
                            'won' => 0,
                            'drawn' => 0,
                            'lost' => 0,
                            'gf' => 0,
                            'ga' => 0,
                            'gd' => 0,
                            'points' => 0,
                        ];
                    }
                    $stats[$teamB]['played']++;
                    $stats[$teamB]['gf'] += $goalsB;
                    $stats[$teamB]['ga'] += $goalsA;
                    if ($goalsB > $goalsA) {
                        $stats[$teamB]['won']++;
                    } elseif ($goalsB < $goalsA) {
                        $stats[$teamB]['lost']++;
                    } else {
                        $stats[$teamB]['drawn']++;
                    }
                }
            }
        }

        foreach ($stats as $team => $row) {
            $row['gd'] = $row['gf'] - $row['ga'];
            $row['points'] = $row['won'] * 3 + $row['drawn'];
            $stats[$team] = $row;
        }

        $table = array_values($stats);

        usort($table, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['gd'] !== $b['gd']) {
                return $b['gd'] <=> $a['gd'];
            }

            return $b['gf'] <=> $a['gf'];
        });

        return $table;
    }
}
