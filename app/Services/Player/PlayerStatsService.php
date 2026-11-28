<?php

namespace App\Services\Player;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlayerStatsService
{
    /**
     * @param  object{id: int}  $player
     * @return array<string, mixed>
     */
    public function forPlayer(object $player, ?int $seasonId = null): array
    {
        [$matchPlayers, $matches] = $this->matchStats($player, $seasonId);

        $stats = $this->aggregateStats($matchPlayers, $matches, $player, $seasonId);

        $specialStats = $this->specialStats($matchPlayers, $matches, $player);

        $matchesMissedQuery = DB::table('match_player')
            ->where('player_id', $player->id)
            ->where('reserve', 1);
        if ($seasonId !== null) {
            $matchesMissedQuery->where('season_id', $seasonId);
        }
        $matchesMissed = $matchesMissedQuery->count();

        return array_merge($stats, $specialStats, ['matches_missed' => $matchesMissed]);
    }

    /**
     * @param  object{id: int}  $player
     * @return array{0: Collection<int, \stdClass>, 1: Collection<int, \stdClass>}
     */
    public function matchStats(object $player, ?int $seasonId = null): array
    {
        $matchPlayerQuery = DB::table('match_player')
            ->where('player_id', $player->id)
            ->where('played', 1);
        if ($seasonId !== null) {
            $matchPlayerQuery->where('season_id', $seasonId);
        }
        $matchPlayers = $matchPlayerQuery->get();
        $matchIds = $matchPlayers->pluck('match_id')->all();

        $matches = DB::table('matches')
            ->whereIn('id', $matchIds);
        if ($seasonId !== null) {
            $matches->where('season_id', $seasonId);
        }
        $matches = $matches->get()->keyBy('id');

        return [$matchPlayers, $matches];
    }

    /**
     * @param  Collection<int, \stdClass>  $matchPlayers
     * @param  Collection<int, \stdClass>|array<int, \stdClass>  $matches
     * @param  object{id: int}  $player
     * @return array<string, int|float>
     */
    public function aggregateStats(Collection $matchPlayers, Collection|array $matches, object $player, ?int $seasonId = null): array
    {
        $teamColumns = [
            'Les Bleus' => 'bleu_goals',
            'Salmons' => 'salmon_goals',
            'Lemons' => 'lemon_goals',
            'Greens' => 'green_goals',
        ];
        $stats = [
            'matches_played' => $matchPlayers->count(),
            'team_goals_for' => 0,
            'team_goals_against' => 0,
            'player_goals' => $matchPlayers->sum('goals'),
            'player_assists' => $matchPlayers->sum('assists'),
            'wins' => 0,
            'draws' => 0,
            'losses' => 0,
            'points' => 0,
            'played_pct' => 0,
            'points_per_game' => 0,
            'team_goal_difference' => 0,
            'goals_to_game_pct' => 0,
            'assists_to_game_pct' => 0,
            'pct_team_goals' => 0,
            'pct_team_assists' => 0,
        ];

        if ($seasonId !== null) {
            $totalMatches = DB::table('matches')->where('season_id', $seasonId)->count();
        } else {
            $totalMatches = DB::table('matches')->count();
        }
        $teamGoalsFor = 0;
        $teamGoalsAgainst = 0;
        $wins = 0;
        $draws = 0;
        $losses = 0;
        $teamGoals = 0;
        $teamAssists = 0;
        $teamGoalsTotal = 0;
        $uniqueMatches = $matchPlayers->unique('match_id');
        foreach ($uniqueMatches as $mp) {
            $matchId = $mp->match_id;
            $match = $matches[$matchId] ?? null;
            if (! $match) {
                continue;
            }
            $teamCol = $teamColumns[$mp->team] ?? null;
            if (! $teamCol) {
                continue;
            }
            $teamGoalsFor += $match->$teamCol ?? 0;
            $opponentCol = null;
            foreach ($teamColumns as $name => $col) {
                if ($name !== $mp->team && isset($match->$col)) {
                    $opponentCol = $col;
                    break;
                }
            }
            $teamGoalsAgainst += $match->$opponentCol ?? 0;
            $teamGoals += $match->$teamCol ?? 0;
            $teamGoalsTotal += $match->$teamCol ?? 0;
            $teamAssistsMatch = $matchPlayers
                ->where('match_id', $mp->match_id)
                ->where('team', $mp->team)
                ->sum('assists');
            $teamAssists += $teamAssistsMatch;

            $scores = [];
            foreach ($teamColumns as $name => $col) {
                if (isset($match->$col)) {
                    $scores[$name] = $match->$col;
                }
            }
            if (count($scores) < 2) {
                continue;
            }
            $maxScore = max($scores);
            $winningTeams = array_keys($scores, $maxScore, true);
            $draw = count($winningTeams) > 1;
            if (in_array($mp->team, $winningTeams)) {
                if ($draw) {
                    $draws++;
                } else {
                    $wins++;
                }
            } else {
                $losses++;
            }
        }
        $stats['team_goals_for'] = $teamGoalsFor;
        $stats['team_goals_against'] = $teamGoalsAgainst;
        $stats['wins'] = $wins;
        $stats['draws'] = $draws;
        $stats['losses'] = $losses;
        $stats['points'] = $wins * 3 + $draws;
        $stats['played_pct'] = $totalMatches
            ? round(100 * $stats['matches_played'] / $totalMatches, 1)
            : 0;
        $stats['points_per_game'] = $stats['matches_played']
            ? round($stats['points'] / $stats['matches_played'], 2)
            : 0;
        $stats['team_goal_difference'] = $teamGoalsFor - $teamGoalsAgainst;
        $stats['goals_to_game_pct'] = $stats['matches_played']
            ? round(100 * $stats['player_goals'] / $stats['matches_played'], 1)
            : 0;
        $stats['assists_to_game_pct'] = $stats['matches_played']
            ? round(100 * $stats['player_assists'] / $stats['matches_played'], 1)
            : 0;

        return $stats;
    }

    /**
     * @param  Collection<int, \stdClass>  $matchPlayers
     * @param  Collection<int, \stdClass>|array<int, \stdClass>  $matches
     * @param  object{id: int}  $player
     * @return array{clean_sheets: int, hattricks: int, braces: int, player_of_match: int}
     */
    public function specialStats(Collection $matchPlayers, Collection|array $matches, object $player): array
    {
        $teamColumns = [
            'Les Bleus' => 'bleu_goals',
            'Salmons' => 'salmon_goals',
            'Lemons' => 'lemon_goals',
            'Greens' => 'green_goals',
        ];
        $uniqueMatches = $matchPlayers->unique('match_id');
        $cleanSheets = 0;
        $hattricks = 0;
        $braces = 0;
        $playerOfMatch = 0;
        foreach ($uniqueMatches as $mp) {
            $match = $matches[$mp->match_id] ?? null;
            if (! $match) {
                continue;
            }
            $teamCol = $teamColumns[$mp->team] ?? null;
            $opponentGoals = null;
            foreach ($teamColumns as $name => $col) {
                if ($name !== $mp->team && isset($match->$col)) {
                    $opponentGoals = $match->$col;
                    break;
                }
            }
            if ($teamCol && isset($match->$teamCol) && $opponentGoals === 0) {
                $cleanSheets++;
            }
            $goalsInMatch = $matchPlayers
                ->where('match_id', $mp->match_id)
                ->where('player_id', $player->id)
                ->sum('goals');
            if ($goalsInMatch >= 3) {
                $hattricks++;
            } elseif ($goalsInMatch == 2) {
                $braces++;
            }
            if (($match->player_of_match_id ?? null) == $player->id) {
                $playerOfMatch++;
            }
        }

        return [
            'clean_sheets' => $cleanSheets,
            'hattricks' => $hattricks,
            'braces' => $braces,
            'player_of_match' => $playerOfMatch,
        ];
    }

    /**
     * @return array{player_goals: float|int, player_assists: float|int, matches_played: float|int, player_of_match: float|int, points_per_game: float|int}
     */
    public function radarMaxStats(?int $seasonId = null): array
    {
        $base = DB::table('match_player as mp')->where('mp.played', 1);
        if ($seasonId !== null) {
            $base->where('mp.season_id', $seasonId);
        }

        $maxGoals = (clone $base)
            ->selectRaw('SUM(mp.goals) as total')
            ->groupBy('mp.player_id')
            ->orderByDesc('total')
            ->limit(1)
            ->value('total');

        $maxAssists = (clone $base)
            ->selectRaw('SUM(mp.assists) as total')
            ->groupBy('mp.player_id')
            ->orderByDesc('total')
            ->limit(1)
            ->value('total');

        $maxMatchesPlayed = (clone $base)
            ->selectRaw('COUNT(*) as total')
            ->groupBy('mp.player_id')
            ->orderByDesc('total')
            ->limit(1)
            ->value('total');

        $maxPotm = (clone $base)
            ->selectRaw('SUM(mp.player_of_match) as total')
            ->groupBy('mp.player_id')
            ->orderByDesc('total')
            ->limit(1)
            ->value('total');

        $teamScoreExpr = "CASE
            WHEN mp.team = 'Salmons' THEN COALESCE(m.salmon_goals, 0)
            WHEN mp.team = 'Les Bleus' THEN COALESCE(m.bleu_goals, 0)
            WHEN mp.team = 'Lemons' THEN COALESCE(m.lemon_goals, 0)
            WHEN mp.team = 'Greens' THEN COALESCE(m.green_goals, 0)
            ELSE 0
        END";

        $totalGoalsExpr = 'COALESCE(m.salmon_goals, 0)
            + COALESCE(m.bleu_goals, 0)
            + COALESCE(m.lemon_goals, 0)
            + COALESCE(m.green_goals, 0)';

        $pointsExpr = "CASE
            WHEN ($teamScoreExpr) > (($totalGoalsExpr) - ($teamScoreExpr)) THEN 3
            WHEN ($teamScoreExpr) = (($totalGoalsExpr) - ($teamScoreExpr)) THEN 1
            ELSE 0
        END";

        $maxPointsPerGameRow = DB::table('match_player as mp')
            ->join('matches as m', 'mp.match_id', '=', 'm.id')
            ->where('mp.played', 1)
            ->when($seasonId !== null, fn ($q) => $q->where('mp.season_id', $seasonId))
            ->selectRaw('mp.player_id')
            ->selectRaw("CAST(SUM($pointsExpr) AS FLOAT) / NULLIF(COUNT(*), 0) as ppg")
            ->groupBy('mp.player_id')
            ->orderByDesc('ppg')
            ->limit(1)
            ->first();

        $maxPointsPerGame = $maxPointsPerGameRow?->ppg;

        $maxStats = [
            'player_goals' => (float) ($maxGoals ?? 0),
            'player_assists' => (float) ($maxAssists ?? 0),
            'matches_played' => (float) ($maxMatchesPlayed ?? 0),
            'player_of_match' => (float) ($maxPotm ?? 0),
            'points_per_game' => (float) ($maxPointsPerGame ?? 0),
        ];

        foreach ($maxStats as $key => $value) {
            if ($value <= 0) {
                $maxStats[$key] = 1;
            }
        }

        return $maxStats;
    }
}
