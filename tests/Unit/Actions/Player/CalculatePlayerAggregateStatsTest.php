<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\CalculatePlayerAggregateStats;
use App\Models\FootballMatch;
use App\Models\Season;
use Tests\TestCase;

class CalculatePlayerAggregateStatsTest extends TestCase
{
    private function score(array $goals): object
    {
        return (object) array_merge(
            ['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null],
            $goals,
        );
    }

    public function test_it_returns_all_zero_stats_in_a_fixed_shape_when_there_are_no_appearances(): void
    {
        $result = (new CalculatePlayerAggregateStats)(collect(), [], (object) ['id' => 1]);

        $this->assertSame([
            'matches_played' => 0,
            'team_goals_for' => 0,
            'team_goals_against' => 0,
            'player_goals' => 0,
            'player_assists' => 0,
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
        ], $result);
    }

    public function test_it_calculates_a_win(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create();
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 2, 'assists' => 1]]);
        $matches = [1 => $this->score(['bleu_goals' => 2, 'salmon_goals' => 1])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1], $season->id);

        $this->assertSame(1, $stats['matches_played']);
        $this->assertSame(2, $stats['team_goals_for']);
        $this->assertSame(1, $stats['team_goals_against']);
        $this->assertSame(1, $stats['team_goal_difference']);
        $this->assertSame(2, $stats['player_goals']);
        $this->assertSame(1, $stats['player_assists']);
        $this->assertSame([1, 0, 0, 3], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
        $this->assertEquals(100.0, $stats['played_pct']);
        $this->assertEquals(3.0, $stats['points_per_game']);
        $this->assertEquals(200.0, $stats['goals_to_game_pct']);
        $this->assertEquals(100.0, $stats['assists_to_game_pct']);
    }

    public function test_it_calculates_a_draw(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 1, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 1, 'salmon_goals' => 1])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame([0, 1, 0, 1], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
        $this->assertSame(0, $stats['team_goal_difference']);
    }

    public function test_it_calculates_a_loss(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 0, 'salmon_goals' => 2])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame([0, 0, 1, 0], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
        $this->assertSame(-2, $stats['team_goal_difference']);
    }

    public function test_it_totals_several_matches_and_rounds_the_derived_percentages(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->count(4)->create();
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 1, 'assists' => 0],
            (object) ['match_id' => 2, 'team' => 'Salmons', 'goals' => 0, 'assists' => 0],
            (object) ['match_id' => 3, 'team' => 'Salmons', 'goals' => 0, 'assists' => 0],
        ]);
        $matches = [
            1 => $this->score(['salmon_goals' => 3, 'bleu_goals' => 1]),
            2 => $this->score(['salmon_goals' => 1, 'bleu_goals' => 1]),
            3 => $this->score(['salmon_goals' => 0, 'bleu_goals' => 2]),
        ];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1], $season->id);

        $this->assertSame([1, 1, 1], [$stats['wins'], $stats['draws'], $stats['losses']]);
        $this->assertSame(4, $stats['points']);
        $this->assertSame(4, $stats['team_goals_for']);
        $this->assertSame(4, $stats['team_goals_against']);
        $this->assertEquals(75.0, $stats['played_pct']);
        $this->assertEquals(1.33, $stats['points_per_game']);
        $this->assertEquals(33.3, $stats['goals_to_game_pct']);
        $this->assertEquals(0.0, $stats['assists_to_game_pct']);
    }

    public function test_it_calculates_the_played_percentage_against_the_given_seasons_matches(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        FootballMatch::factory()->for($firstSeason)->count(2)->create();
        FootballMatch::factory()->for($secondSeason)->count(2)->create();
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 1, 'salmon_goals' => 0])];

        $firstSeasonStats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1], $firstSeason->id);
        $allSeasonsStats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1], 'all');
        $defaultStats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertEquals(50.0, $firstSeasonStats['played_pct']);
        $this->assertEquals(25.0, $allSeasonsStats['played_pct']);
        $this->assertEquals(25.0, $defaultStats['played_pct']);
    }

    public function test_it_reports_a_zero_played_percentage_when_there_are_no_matches_in_the_season(): void
    {
        $emptySeason = Season::factory()->create();
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 1, 'salmon_goals' => 0])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1], $emptySeason->id);

        $this->assertSame(0, $stats['played_pct']);
    }

    public function test_it_counts_only_the_first_opponents_goals_against_in_a_multi_team_match(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => 3])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(2, $stats['team_goals_for']);
        $this->assertSame(1, $stats['team_goals_against']);
        $this->assertSame(1, $stats['losses']);
    }

    public function test_it_counts_team_goals_but_no_result_when_only_one_team_has_a_score(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 3])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $stats['matches_played']);
        $this->assertSame(3, $stats['team_goals_for']);
        $this->assertSame(0, $stats['team_goals_against']);
        $this->assertSame([0, 0, 0, 0], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
    }

    public function test_it_counts_an_appearance_without_a_team_or_match_record_as_played_but_adds_no_results(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => null, 'goals' => 1, 'assists' => 2],
            (object) ['match_id' => 9, 'team' => 'Les Bleus', 'goals' => 1, 'assists' => 0],
        ]);
        $matches = [1 => $this->score(['bleu_goals' => 2, 'salmon_goals' => 1])];

        $stats = (new CalculatePlayerAggregateStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(2, $stats['matches_played']);
        $this->assertSame(2, $stats['player_goals']);
        $this->assertSame(2, $stats['player_assists']);
        $this->assertSame(0, $stats['team_goals_for']);
        $this->assertSame([0, 0, 0, 0], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
    }
}
