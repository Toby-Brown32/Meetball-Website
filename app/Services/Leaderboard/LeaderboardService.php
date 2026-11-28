<?php

namespace App\Services\Leaderboard;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeaderboardService
{
    /**
     * @return Collection<int, \stdClass>
     *
     * @throws InvalidArgumentException
     */
    public function forStat(string $stat, ?int $seasonId = null, ?int $limit = null): Collection
    {
        return match ($stat) {
            'goals' => $this->goals($seasonId, $limit),
            'assists' => $this->assists($seasonId, $limit),
            'goal_involvements' => $this->goalInvolvements($seasonId, $limit),
            'goal_difference' => $this->goalDifference($seasonId, $limit),
            'player_of_match' => $this->playerOfMatch($seasonId, $limit),
            'team_goals_for' => $this->teamGoalsFor($seasonId, $limit),
            'matches_played' => $this->matchesPlayed($seasonId, $limit),
            default => throw new InvalidArgumentException("Unknown leaderboard stat: $stat"),
        };
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function goals(?int $seasonId = null, ?int $limit = null): Collection
    {
        $query = DB::table('players')
            ->select('players.id', 'players.forename', 'players.surname', DB::raw('SUM(mp.goals) as goals'))
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('goals')
            ->orderBy('players.surname')
            ->orderBy('players.forename');

        return $this->limited($query, $limit)->get();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function assists(?int $seasonId = null, ?int $limit = null): Collection
    {
        $query = DB::table('players')
            ->select('players.id', 'players.forename', 'players.surname', DB::raw('SUM(mp.assists) as assists'))
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('assists')
            ->orderBy('players.surname')
            ->orderBy('players.forename');

        return $this->limited($query, $limit)->get();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function goalInvolvements(?int $seasonId = null, ?int $limit = null): Collection
    {
        $query = DB::table('players')
            ->select(
                'players.id',
                'players.forename',
                'players.surname',
                DB::raw('SUM(mp.goals + mp.assists) as goal_involvements')
            )
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('goal_involvements')
            ->orderBy('players.surname')
            ->orderBy('players.forename');

        return $this->limited($query, $limit)->get();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function goalDifference(?int $seasonId = null, ?int $limit = null): Collection
    {
        $teamGoalsForExpr = "CASE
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

        $query = DB::table('players')
            ->select(
                'players.id',
                'players.forename',
                'players.surname',
                DB::raw("SUM($teamGoalsForExpr) as team_goals_for"),
                DB::raw("SUM(($totalGoalsExpr) - ($teamGoalsForExpr)) as team_goals_against"),
                DB::raw("(SUM($teamGoalsForExpr) - SUM(($totalGoalsExpr) - ($teamGoalsForExpr))) as goal_difference")
            )
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->join('matches as m', 'mp.match_id', '=', 'm.id')
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('goal_difference')
            ->orderBy('players.surname')
            ->orderBy('players.forename');

        return $this->limited($query, $limit)->get();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function playerOfMatch(?int $seasonId = null, ?int $limit = null): Collection
    {
        $query = DB::table('players')
            ->select(
                'players.id',
                'players.forename',
                'players.surname',
                DB::raw('SUM(mp.player_of_match) as player_of_match')
            )
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('player_of_match')
            ->orderBy('players.surname')
            ->orderBy('players.forename');

        return $this->limited($query, $limit)->get();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function teamGoalsFor(?int $seasonId = null, ?int $limit = null): Collection
    {
        $query = DB::table('players')
            ->select('players.id', 'players.forename', 'players.surname', DB::raw('SUM(CASE
                WHEN mp.team = "Salmons" THEN m.salmon_goals
                WHEN mp.team = "Les Bleus" THEN m.bleu_goals
                WHEN mp.team = "Lemons" THEN m.lemon_goals
                WHEN mp.team = "Greens" THEN m.green_goals
                ELSE 0 END) as team_goals_for'))
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->leftJoin('matches as m', function ($join) {
                $join->on('mp.match_id', '=', 'm.id');
            })
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('team_goals_for')
            ->orderBy('players.surname')
            ->orderBy('players.forename');

        return $this->limited($query, $limit)->get();
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function matchesPlayed(?int $seasonId = null, ?int $limit = null): Collection
    {
        $totalMatchesQuery = DB::table('matches');
        if ($seasonId !== null) {
            $totalMatchesQuery->where('season_id', $seasonId);
        }
        $totalMatches = $totalMatchesQuery->count();

        $query = DB::table('players')
            ->select('players.id', 'players.forename', 'players.surname', DB::raw('SUM(mp.played) as played'))
            ->join('match_player as mp', $this->playedAppearances($seasonId))
            ->groupBy('players.id', 'players.forename', 'players.surname')
            ->orderByDesc('played')
            ->orderBy('players.surname')
            ->orderBy('players.forename');
        $players = $this->limited($query, $limit)->get();

        foreach ($players as $player) {
            $player->played = (int) $player->played;
            $player->played_pct = $totalMatches ? round(100 * $player->played / $totalMatches, 1) : 0;
        }

        return $players;
    }

    private function playedAppearances(?int $seasonId): Closure
    {
        return function (JoinClause $join) use ($seasonId) {
            $join->on('players.id', '=', 'mp.player_id');
            $join->where('mp.played', '=', 1);
            if ($seasonId !== null) {
                $join->where('mp.season_id', '=', $seasonId);
            }
        };
    }

    private function limited(Builder $query, ?int $limit): Builder
    {
        if ($limit) {
            $query->limit($limit);
        }

        return $query;
    }
}
