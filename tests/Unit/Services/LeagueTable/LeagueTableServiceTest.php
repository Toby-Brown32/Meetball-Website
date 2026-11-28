<?php

namespace Tests\Unit\Services\LeagueTable;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\LeagueTable\LeagueTableService;
use Tests\TestCase;

class LeagueTableServiceTest extends TestCase
{
    public function test_it_builds_a_row_per_player_with_played_wins_and_points_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($alice)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create(['team' => 'Salmons']);

        $result = (new LeagueTableService)->playerTable($season->id);

        $this->assertTrue(array_is_list($result));
        $this->assertEquals([
            ['player_id' => $alice->id, 'player' => 'Alice Smith', 'played' => 1, 'wins' => 1, 'points' => 3],
            ['player_id' => $bob->id, 'player' => 'Bob Jones', 'played' => 1, 'wins' => 0, 'points' => 0],
        ], $result);
    }

    public function test_it_gives_each_player_on_a_drawing_team_a_draw_and_a_point_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $bleu = Player::factory()->create();
        $salmon = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);

        $rows = collect((new LeagueTableService)->playerTable($season->id))->keyBy('player_id');

        foreach ([$bleu, $salmon] as $player) {
            $this->assertSame(1, $rows[$player->id]['played']);
            $this->assertSame(0, $rows[$player->id]['wins']);
            $this->assertSame(1, $rows[$player->id]['draws']);
            $this->assertSame(1, $rows[$player->id]['points']);
        }
    }

    public function test_it_awards_a_draw_only_to_the_tied_leaders_of_a_three_team_match_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 2, 'lemon_goals' => 0, 'green_goals' => null]);
        $bleu = Player::factory()->create();
        $salmon = Player::factory()->create();
        $lemon = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);

        $rows = collect((new LeagueTableService)->playerTable($season->id))->keyBy('player_id');

        $this->assertSame(1, $rows[$bleu->id]['points']);
        $this->assertSame(1, $rows[$salmon->id]['points']);
        $this->assertSame(0, $rows[$lemon->id]['points']);
        $this->assertSame(1, $rows[$lemon->id]['played']);
        $this->assertArrayNotHasKey('draws', $rows[$lemon->id]);
    }

    public function test_it_orders_by_points_then_wins_then_matches_played_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $firstDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $thirdDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $bigWin = FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $oneLoss = Player::factory()->create(['forename' => 'D', 'surname' => 'One']);
        $twoLosses = Player::factory()->create(['forename' => 'E', 'surname' => 'Two']);
        $threeDraws = Player::factory()->create(['forename' => 'B', 'surname' => 'Three']);
        $oneWin = Player::factory()->create(['forename' => 'A', 'surname' => 'Four']);
        $twoWins = Player::factory()->create(['forename' => 'C', 'surname' => 'Five']);
        MatchPlayer::factory()->played()->for($bigWin, 'match')->for($season)->for($oneLoss)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($twoLosses)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($bigWin, 'match')->for($season)->for($twoLosses)->create(['team' => 'Salmons']);
        foreach ([$firstDraw, $secondDraw, $thirdDraw] as $draw) {
            MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($threeDraws)->create(['team' => 'Salmons']);
        }
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($oneWin)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($twoWins)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($bigWin, 'match')->for($season)->for($twoWins)->create(['team' => 'Les Bleus']);

        $result = (new LeagueTableService)->playerTable($season->id);

        $this->assertSame(
            [$twoWins->id, $oneWin->id, $threeDraws->id, $twoLosses->id, $oneLoss->id],
            array_column($result, 'player_id'),
        );
        $this->assertSame([6, 3, 3, 0, 0], array_column($result, 'points'));
        $this->assertSame([2, 1, 0, 0, 0], array_column($result, 'wins'));
        $this->assertSame([2, 1, 3, 2, 1], array_column($result, 'played'));
    }

    public function test_it_lists_but_does_not_count_an_appearance_for_a_team_without_a_recorded_score_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $lemon = Player::factory()->create(['forename' => 'Len', 'surname' => 'Lemon']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);

        $result = (new LeagueTableService)->playerTable($season->id);

        $this->assertEquals([
            ['player_id' => $lemon->id, 'player' => 'Len Lemon', 'played' => 0, 'wins' => 0, 'points' => 0],
        ], $result);
    }

    public function test_it_counts_a_played_match_but_awards_no_result_when_only_one_team_has_a_score_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        $row = (new LeagueTableService)->playerTable($season->id)[0];

        $this->assertSame(1, $row['played']);
        $this->assertSame(0, $row['wins']);
        $this->assertSame(0, $row['points']);
    }

    public function test_it_only_counts_the_given_season_in_the_player_table(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $won = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $drawn = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $secondSeasonOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($won, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($drawn, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($drawn, 'match')->for($secondSeason)->for($secondSeasonOnly)->create(['team' => 'Salmons']);

        $firstSeasonRows = (new LeagueTableService)->playerTable($firstSeason->id);
        $secondSeasonRows = collect((new LeagueTableService)->playerTable($secondSeason->id))->keyBy('player_id');

        $this->assertSame([$player->id], array_column($firstSeasonRows, 'player_id'));
        $this->assertSame(3, $firstSeasonRows[0]['points']);
        $this->assertSame(1, $secondSeasonRows[$player->id]['points']);
        $this->assertSame(1, $secondSeasonRows[$player->id]['played']);
        $this->assertCount(2, $secondSeasonRows);
    }

    public function test_it_counts_every_season_when_the_season_is_all_in_the_player_table(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $won = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $drawn = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($won, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($drawn, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $result = (new LeagueTableService)->playerTable(null);

        $this->assertCount(1, $result);
        $this->assertSame(2, $result[0]['played']);
        $this->assertSame(1, $result[0]['wins']);
        $this->assertSame(1, $result[0]['draws']);
        $this->assertSame(4, $result[0]['points']);
    }

    public function test_it_ignores_reserves_and_players_without_appearances_in_the_player_table(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $reserve = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($reserve)->create(['team' => 'Les Bleus']);

        $result = (new LeagueTableService)->playerTable($season->id);

        $this->assertSame([$player->id], array_column($result, 'player_id'));
    }

    public function test_it_returns_an_empty_list_when_nobody_has_played_in_the_player_table(): void
    {
        Player::factory()->count(2)->create();

        $this->assertSame([], (new LeagueTableService)->playerTable(null));
    }

    public function test_it_builds_a_row_per_team_from_a_two_team_match_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new LeagueTableService)->teamTable($season->id);

        $this->assertTrue(array_is_list($result));
        $this->assertEquals([
            ['team' => 'Les Bleus', 'played' => 1, 'won' => 1, 'drawn' => 0, 'lost' => 0, 'gf' => 2, 'ga' => 1, 'gd' => 1, 'points' => 3],
            ['team' => 'Salmons', 'played' => 1, 'won' => 0, 'drawn' => 0, 'lost' => 1, 'gf' => 1, 'ga' => 2, 'gd' => -1, 'points' => 0],
        ], $result);
    }

    public function test_it_plays_every_pair_of_teams_once_in_a_four_team_match_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => 0, 'green_goals' => 0]);

        $result = collect((new LeagueTableService)->teamTable($season->id))->keyBy('team');

        $this->assertCount(4, $result);
        $this->assertEquals(['team' => 'Les Bleus', 'played' => 3, 'won' => 3, 'drawn' => 0, 'lost' => 0, 'gf' => 6, 'ga' => 1, 'gd' => 5, 'points' => 9], $result['Les Bleus']);
        $this->assertEquals(['team' => 'Salmons', 'played' => 3, 'won' => 2, 'drawn' => 0, 'lost' => 1, 'gf' => 3, 'ga' => 2, 'gd' => 1, 'points' => 6], $result['Salmons']);
        $this->assertEquals(['team' => 'Lemons', 'played' => 3, 'won' => 0, 'drawn' => 1, 'lost' => 2, 'gf' => 0, 'ga' => 3, 'gd' => -3, 'points' => 1], $result['Lemons']);
        $this->assertEquals(['team' => 'Greens', 'played' => 3, 'won' => 0, 'drawn' => 1, 'lost' => 2, 'gf' => 0, 'ga' => 3, 'gd' => -3, 'points' => 1], $result['Greens']);
    }

    public function test_it_gives_both_teams_a_draw_and_a_point_for_a_level_score_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = collect((new LeagueTableService)->teamTable($season->id))->keyBy('team');

        $this->assertSame(1, $result['Les Bleus']['drawn']);
        $this->assertSame(1, $result['Salmons']['drawn']);
        $this->assertSame(1, $result['Les Bleus']['points']);
        $this->assertSame(1, $result['Salmons']['points']);
        $this->assertSame(0, $result['Les Bleus']['gd']);
    }

    public function test_it_treats_a_score_of_zero_as_a_recorded_score_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 0, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new LeagueTableService)->teamTable($season->id);

        $this->assertSame(['Les Bleus', 'Salmons'], array_column($result, 'team'));
        $this->assertSame([1, 1], array_column($result, 'drawn'));
    }

    public function test_it_leaves_out_teams_without_a_recorded_score_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $teams = array_column((new LeagueTableService)->teamTable($season->id), 'team');

        $this->assertSame(['Les Bleus', 'Salmons'], $teams);
    }

    public function test_it_ignores_a_match_with_only_one_recorded_score_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null]);

        $this->assertSame([], (new LeagueTableService)->teamTable($season->id));
    }

    public function test_it_accumulates_results_across_matches_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = collect((new LeagueTableService)->teamTable($season->id))->keyBy('team');

        $this->assertEquals(['team' => 'Les Bleus', 'played' => 2, 'won' => 2, 'drawn' => 0, 'lost' => 0, 'gf' => 5, 'ga' => 1, 'gd' => 4, 'points' => 6], $result['Les Bleus']);
        $this->assertEquals(['team' => 'Salmons', 'played' => 2, 'won' => 0, 'drawn' => 0, 'lost' => 2, 'gf' => 1, 'ga' => 5, 'gd' => -4, 'points' => 0], $result['Salmons']);
    }

    public function test_it_orders_by_points_then_goal_difference_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => 5, 'green_goals' => 4]);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new LeagueTableService)->teamTable($season->id);

        $this->assertSame(['Les Bleus', 'Lemons', 'Greens', 'Salmons'], array_column($result, 'team'));
        $this->assertSame([3, 3, 0, 0], array_column($result, 'points'));
        $this->assertSame([2, 1, -1, -2], array_column($result, 'gd'));
        $this->assertSame([2, 5, 4, 0], array_column($result, 'gf'));
    }

    public function test_it_orders_by_goals_for_when_points_and_goal_difference_tie_in_the_team_table(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => 1, 'green_goals' => 0]);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $result = (new LeagueTableService)->teamTable($season->id);

        $this->assertSame(['Les Bleus', 'Lemons', 'Salmons', 'Greens'], array_column($result, 'team'));
        $this->assertSame([3, 3, 0, 0], array_column($result, 'points'));
        $this->assertSame([1, 1, -1, -1], array_column($result, 'gd'));
        $this->assertSame([2, 1, 1, 0], array_column($result, 'gf'));
    }

    public function test_it_only_counts_the_given_season_in_the_team_table(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 0, 'salmon_goals' => 0, 'lemon_goals' => 4, 'green_goals' => null]);

        $firstSeasonTeams = array_column((new LeagueTableService)->teamTable($firstSeason->id), 'team');
        $secondSeasonTeams = array_column((new LeagueTableService)->teamTable($secondSeason->id), 'team');

        $this->assertEqualsCanonicalizing(['Les Bleus', 'Salmons'], $firstSeasonTeams);
        $this->assertEqualsCanonicalizing(['Les Bleus', 'Salmons', 'Lemons'], $secondSeasonTeams);
    }

    public function test_it_counts_every_season_when_the_season_is_all_in_the_team_table(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);

        $result = collect((new LeagueTableService)->teamTable(null))->keyBy('team');

        $this->assertSame(2, $result['Les Bleus']['played']);
        $this->assertSame(3, $result['Les Bleus']['gf']);
        $this->assertSame(6, $result['Les Bleus']['points']);
    }

    public function test_it_returns_an_empty_list_when_there_are_no_matches_in_the_team_table(): void
    {
        $this->assertSame([], (new LeagueTableService)->teamTable(null));
    }
}
