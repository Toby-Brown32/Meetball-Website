<?php

namespace Tests\Unit\Actions\LeagueTable;

use App\Actions\LeagueTable\CalculateTeamLeagueTable;
use App\Models\FootballMatch;
use App\Models\Season;
use Tests\TestCase;

class CalculateTeamLeagueTableTest extends TestCase
{
    public function test_it_builds_a_row_per_team_from_a_two_team_match(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new CalculateTeamLeagueTable)($season->id);

        $this->assertTrue(array_is_list($result));
        $this->assertEquals([
            ['team' => 'Les Bleus', 'played' => 1, 'won' => 1, 'drawn' => 0, 'lost' => 0, 'gf' => 2, 'ga' => 1, 'gd' => 1, 'points' => 3],
            ['team' => 'Salmons', 'played' => 1, 'won' => 0, 'drawn' => 0, 'lost' => 1, 'gf' => 1, 'ga' => 2, 'gd' => -1, 'points' => 0],
        ], $result);
    }

    public function test_it_plays_every_pair_of_teams_once_in_a_four_team_match(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => 0, 'green_goals' => 0]);

        $result = collect((new CalculateTeamLeagueTable)($season->id))->keyBy('team');

        $this->assertCount(4, $result);
        $this->assertEquals(['team' => 'Les Bleus', 'played' => 3, 'won' => 3, 'drawn' => 0, 'lost' => 0, 'gf' => 6, 'ga' => 1, 'gd' => 5, 'points' => 9], $result['Les Bleus']);
        $this->assertEquals(['team' => 'Salmons', 'played' => 3, 'won' => 2, 'drawn' => 0, 'lost' => 1, 'gf' => 3, 'ga' => 2, 'gd' => 1, 'points' => 6], $result['Salmons']);
        $this->assertEquals(['team' => 'Lemons', 'played' => 3, 'won' => 0, 'drawn' => 1, 'lost' => 2, 'gf' => 0, 'ga' => 3, 'gd' => -3, 'points' => 1], $result['Lemons']);
        $this->assertEquals(['team' => 'Greens', 'played' => 3, 'won' => 0, 'drawn' => 1, 'lost' => 2, 'gf' => 0, 'ga' => 3, 'gd' => -3, 'points' => 1], $result['Greens']);
    }

    public function test_it_gives_both_teams_a_draw_and_a_point_for_a_level_score(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = collect((new CalculateTeamLeagueTable)($season->id))->keyBy('team');

        $this->assertSame(1, $result['Les Bleus']['drawn']);
        $this->assertSame(1, $result['Salmons']['drawn']);
        $this->assertSame(1, $result['Les Bleus']['points']);
        $this->assertSame(1, $result['Salmons']['points']);
        $this->assertSame(0, $result['Les Bleus']['gd']);
    }

    public function test_it_treats_a_score_of_zero_as_a_recorded_score(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 0, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new CalculateTeamLeagueTable)($season->id);

        $this->assertSame(['Les Bleus', 'Salmons'], array_column($result, 'team'));
        $this->assertSame([1, 1], array_column($result, 'drawn'));
    }

    public function test_it_leaves_out_teams_without_a_recorded_score(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $teams = array_column((new CalculateTeamLeagueTable)($season->id), 'team');

        $this->assertSame(['Les Bleus', 'Salmons'], $teams);
    }

    public function test_it_ignores_a_match_with_only_one_recorded_score(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null]);

        $this->assertSame([], (new CalculateTeamLeagueTable)($season->id));
    }

    public function test_it_accumulates_results_across_matches(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = collect((new CalculateTeamLeagueTable)($season->id))->keyBy('team');

        $this->assertEquals(['team' => 'Les Bleus', 'played' => 2, 'won' => 2, 'drawn' => 0, 'lost' => 0, 'gf' => 5, 'ga' => 1, 'gd' => 4, 'points' => 6], $result['Les Bleus']);
        $this->assertEquals(['team' => 'Salmons', 'played' => 2, 'won' => 0, 'drawn' => 0, 'lost' => 2, 'gf' => 1, 'ga' => 5, 'gd' => -4, 'points' => 0], $result['Salmons']);
    }

    public function test_it_orders_by_points_then_goal_difference(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => 5, 'green_goals' => 4]);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new CalculateTeamLeagueTable)($season->id);

        $this->assertSame(['Les Bleus', 'Lemons', 'Greens', 'Salmons'], array_column($result, 'team'));
        $this->assertSame([3, 3, 0, 0], array_column($result, 'points'));
        $this->assertSame([2, 1, -1, -2], array_column($result, 'gd'));
        $this->assertSame([2, 5, 4, 0], array_column($result, 'gf'));
    }

    public function test_it_orders_by_goals_for_when_points_and_goal_difference_tie(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => 1, 'green_goals' => 0]);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new CalculateTeamLeagueTable)($season->id);

        $this->assertSame(['Les Bleus', 'Lemons', 'Salmons', 'Greens'], array_column($result, 'team'));
        $this->assertSame([3, 3, 0, 0], array_column($result, 'points'));
        $this->assertSame([1, 1, -1, -1], array_column($result, 'gd'));
        $this->assertSame([2, 1, 1, 0], array_column($result, 'gf'));
    }

    public function test_it_only_counts_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 0, 'salmon_goals' => 0, 'lemon_goals' => 4, 'green_goals' => null]);

        $firstSeasonTeams = array_column((new CalculateTeamLeagueTable)($firstSeason->id), 'team');
        $secondSeasonTeams = array_column((new CalculateTeamLeagueTable)($secondSeason->id), 'team');

        $this->assertEqualsCanonicalizing(['Les Bleus', 'Salmons'], $firstSeasonTeams);
        $this->assertEqualsCanonicalizing(['Les Bleus', 'Salmons', 'Lemons'], $secondSeasonTeams);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);

        $result = collect((new CalculateTeamLeagueTable)('all'))->keyBy('team');

        $this->assertSame(2, $result['Les Bleus']['played']);
        $this->assertSame(3, $result['Les Bleus']['gf']);
        $this->assertSame(6, $result['Les Bleus']['points']);
    }

    public function test_it_returns_an_empty_list_when_there_are_no_matches(): void
    {
        $this->assertSame([], (new CalculateTeamLeagueTable)('all'));
    }
}
