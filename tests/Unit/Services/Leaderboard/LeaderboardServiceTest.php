<?php

namespace Tests\Unit\Services\Leaderboard;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\Leaderboard\LeaderboardService;
use InvalidArgumentException;
use Tests\TestCase;

class LeaderboardServiceTest extends TestCase
{
    public function test_it_orders_players_by_goals_then_surname_then_forename_for_goals(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($zoe)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($alice)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($carl)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create(['goals' => 5]);

        $result = (new LeaderboardService)->goals($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([5, 2, 2, 2], $result->pluck('goals')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_stat_for_goals(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => 3]);

        $row = (new LeaderboardService)->goals($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(3, $row->goals);
    }

    public function test_it_sums_a_players_goals_across_matches_for_goals(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create(['goals' => 3]);

        $result = (new LeaderboardService)->goals($season->id);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->goals);
    }

    public function test_it_only_counts_the_given_season_for_goals(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 3]);

        $firstSeasonResult = (new LeaderboardService)->goals($firstSeason->id);
        $secondSeasonResult = (new LeaderboardService)->goals($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->goals);
        $this->assertEquals(3, $secondSeasonResult->first()->goals);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_goals(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 3]);

        $result = (new LeaderboardService)->goals(null);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->goals);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances_for_goals(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create(['goals' => 3]);

        $result = (new LeaderboardService)->goals($quietSeason->id);

        $this->assertCount(0, $result);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_goals(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => $index + 1]);
        }

        $limited = (new LeaderboardService)->goals($season->id, 3);
        $unlimited = (new LeaderboardService)->goals($season->id);
        $nullLimit = (new LeaderboardService)->goals($season->id, null);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
        $this->assertCount(5, $nullLimit);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_goals(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['goals' => 1]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['goals' => 9]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['goals' => 9]);

        $result = (new LeaderboardService)->goals($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(1, $result->first()->goals);
    }

    public function test_it_excludes_players_without_any_appearances_for_goals(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['goals' => 2]);

        $result = (new LeaderboardService)->goals($season->id);

        $this->assertSame([$appeared->id], $result->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_goals(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->goals(null));
    }

    public function test_it_orders_players_by_assists_then_surname_then_forename_for_assists(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($zoe)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($alice)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($carl)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create(['assists' => 5]);

        $result = (new LeaderboardService)->assists($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([5, 2, 2, 2], $result->pluck('assists')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_stat_for_assists(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['assists' => 3]);

        $row = (new LeaderboardService)->assists($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(3, $row->assists);
    }

    public function test_it_sums_a_players_assists_across_matches_for_assists(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create(['assists' => 3]);

        $result = (new LeaderboardService)->assists($season->id);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->assists);
    }

    public function test_it_only_counts_the_given_season_for_assists(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['assists' => 3]);

        $firstSeasonResult = (new LeaderboardService)->assists($firstSeason->id);
        $secondSeasonResult = (new LeaderboardService)->assists($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->assists);
        $this->assertEquals(3, $secondSeasonResult->first()->assists);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_assists(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['assists' => 3]);

        $result = (new LeaderboardService)->assists(null);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->assists);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances_for_assists(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create(['assists' => 3]);

        $result = (new LeaderboardService)->assists($quietSeason->id);

        $this->assertCount(0, $result);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_assists(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['assists' => $index + 1]);
        }

        $limited = (new LeaderboardService)->assists($season->id, 3);
        $unlimited = (new LeaderboardService)->assists($season->id);
        $nullLimit = (new LeaderboardService)->assists($season->id, null);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
        $this->assertCount(5, $nullLimit);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_assists(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['assists' => 1]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['assists' => 9]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['assists' => 9]);

        $result = (new LeaderboardService)->assists($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(1, $result->first()->assists);
    }

    public function test_it_excludes_players_without_any_appearances_for_assists(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['assists' => 2]);

        $result = (new LeaderboardService)->assists($season->id);

        $this->assertSame([$appeared->id], $result->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_assists(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->assists(null));
    }

    public function test_it_orders_players_by_goal_involvements_then_surname_then_forename_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($zoe)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($alice)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($carl)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create(['goals' => 5]);

        $result = (new LeaderboardService)->goalInvolvements($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([5, 2, 2, 2], $result->pluck('goal_involvements')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_stat_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => 3]);

        $row = (new LeaderboardService)->goalInvolvements($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(3, $row->goal_involvements);
    }

    public function test_it_sums_a_players_goal_involvements_across_matches_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create(['goals' => 3]);

        $result = (new LeaderboardService)->goalInvolvements($season->id);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->goal_involvements);
    }

    public function test_it_only_counts_the_given_season_for_goal_involvements(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 3]);

        $firstSeasonResult = (new LeaderboardService)->goalInvolvements($firstSeason->id);
        $secondSeasonResult = (new LeaderboardService)->goalInvolvements($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->goal_involvements);
        $this->assertEquals(3, $secondSeasonResult->first()->goal_involvements);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_goal_involvements(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 3]);

        $result = (new LeaderboardService)->goalInvolvements(null);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->goal_involvements);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances_for_goal_involvements(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create(['goals' => 3]);

        $result = (new LeaderboardService)->goalInvolvements($quietSeason->id);

        $this->assertCount(0, $result);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => $index + 1]);
        }

        $limited = (new LeaderboardService)->goalInvolvements($season->id, 3);
        $unlimited = (new LeaderboardService)->goalInvolvements($season->id);
        $nullLimit = (new LeaderboardService)->goalInvolvements($season->id, null);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
        $this->assertCount(5, $nullLimit);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['goals' => 1]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['goals' => 9]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['goals' => 9]);

        $result = (new LeaderboardService)->goalInvolvements($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(1, $result->first()->goal_involvements);
    }

    public function test_it_excludes_players_without_any_appearances_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['goals' => 2]);

        $result = (new LeaderboardService)->goalInvolvements($season->id);

        $this->assertSame([$appeared->id], $result->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_goal_involvements(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->goalInvolvements(null));
    }

    public function test_it_adds_goals_and_assists_together_for_goal_involvements(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $scorer = Player::factory()->create();
        $creator = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($scorer)->create(['goals' => 2, 'assists' => 3]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($scorer)->create(['goals' => 1, 'assists' => 0]);
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($creator)->create(['goals' => 0, 'assists' => 4]);

        $result = (new LeaderboardService)->goalInvolvements($season->id);

        $this->assertSame([$scorer->id, $creator->id], $result->pluck('id')->all());
        $this->assertEquals([6, 4], $result->pluck('goal_involvements')->all());
    }

    public function test_it_calculates_goals_for_against_and_difference_per_player_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $salmon = Player::factory()->create();
        $bleu = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);

        $result = (new LeaderboardService)->goalDifference($season->id);

        $this->assertSame([$salmon->id, $bleu->id], $result->pluck('id')->all());
        $this->assertEquals([3, 1], $result->pluck('team_goals_for')->all());
        $this->assertEquals([1, 3], $result->pluck('team_goals_against')->all());
        $this->assertEquals([2, -2], $result->pluck('goal_difference')->all());
    }

    public function test_it_works_out_each_matchs_difference_for_every_team_colour_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'bleu_goals' => 2, 'lemon_goals' => 3, 'green_goals' => 4]);
        $salmon = Player::factory()->create();
        $bleu = Player::factory()->create();
        $lemon = Player::factory()->create();
        $green = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($green)->create(['team' => 'Greens']);

        $result = (new LeaderboardService)->goalDifference($season->id)->keyBy('id');

        $this->assertEquals(1 - 9, $result[$salmon->id]->goal_difference);
        $this->assertEquals(2 - 8, $result[$bleu->id]->goal_difference);
        $this->assertEquals(3 - 7, $result[$lemon->id]->goal_difference);
        $this->assertEquals(4 - 6, $result[$green->id]->goal_difference);
    }

    public function test_it_sums_a_players_difference_across_matches_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $won = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $lost = FootballMatch::factory()->for($season)->create(['salmon_goals' => 0, 'bleu_goals' => null, 'lemon_goals' => 2, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($won, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($lost, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $row = (new LeaderboardService)->goalDifference($season->id)->first();

        $this->assertEquals(3, $row->team_goals_for);
        $this->assertEquals(3, $row->team_goals_against);
        $this->assertEquals(0, $row->goal_difference);
    }

    public function test_it_treats_a_player_without_a_team_as_scoring_nothing_for_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => null]);

        $row = (new LeaderboardService)->goalDifference($season->id)->first();

        $this->assertEquals(0, $row->team_goals_for);
        $this->assertEquals(4, $row->team_goals_against);
        $this->assertEquals(-4, $row->goal_difference);
    }

    public function test_it_orders_by_difference_then_surname_then_forename_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => 2, 'lemon_goals' => 5, 'green_goals' => null]);
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        $lemon = Player::factory()->create(['forename' => 'Len', 'surname' => 'Lemon']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($zoe)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($alice)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($carl)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);

        $result = (new LeaderboardService)->goalDifference($season->id);

        $this->assertSame([$lemon->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([1, -5, -5, -5], $result->pluck('goal_difference')->all());
    }

    public function test_it_returns_the_player_name_and_id_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $row = (new LeaderboardService)->goalDifference($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
    }

    public function test_it_only_counts_the_given_season_for_goal_difference(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['salmon_goals' => 5, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Salmons']);

        $firstSeasonResult = (new LeaderboardService)->goalDifference($firstSeason->id);
        $secondSeasonResult = (new LeaderboardService)->goalDifference($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->goal_difference);
        $this->assertEquals(4, $secondSeasonResult->first()->goal_difference);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_goal_difference(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['salmon_goals' => 5, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Salmons']);

        $result = (new LeaderboardService)->goalDifference(null);

        $this->assertCount(1, $result);
        $this->assertEquals(6, $result->first()->goal_difference);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => $index + 1, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        }

        $limited = (new LeaderboardService)->goalDifference($season->id, 3);
        $unlimited = (new LeaderboardService)->goalDifference($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $playedMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $reserveMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 9, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($playedMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($reserveMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($reserveMatch, 'match')->for($season)->for($reserveOnly)->create(['team' => 'Salmons']);

        $result = (new LeaderboardService)->goalDifference($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(2, $result->first()->goal_difference);
    }

    public function test_it_excludes_players_without_any_appearances_for_goal_difference(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['team' => 'Salmons']);

        $this->assertSame([$appeared->id], (new LeaderboardService)->goalDifference($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_goal_difference(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->goalDifference(null));
    }

    public function test_it_orders_players_by_player_of_match_awards_then_surname_then_forename_for_player_of_match(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(3)->create();
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        foreach ($matches as $match) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create(['player_of_match' => true]);
        }
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($zoe)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($matches[1], 'match')->for($season)->for($alice)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($matches[2], 'match')->for($season)->for($carl)->create(['player_of_match' => true]);

        $result = (new LeaderboardService)->playerOfMatch($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([3, 1, 1, 1], $result->pluck('player_of_match')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_count_for_player_of_match(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['player_of_match' => true]);

        $row = (new LeaderboardService)->playerOfMatch($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(1, $row->player_of_match);
    }

    public function test_it_includes_players_who_played_but_never_won_with_a_zero_count_for_player_of_match(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $winner = Player::factory()->create();
        $loser = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($winner)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($loser)->create(['player_of_match' => false]);

        $result = (new LeaderboardService)->playerOfMatch($season->id);

        $this->assertSame([$winner->id, $loser->id], $result->pluck('id')->all());
        $this->assertEquals([1, 0], $result->pluck('player_of_match')->all());
    }

    public function test_it_only_counts_the_given_season_for_player_of_match(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $thirdMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($thirdMatch, 'match')->for($secondSeason)->for($player)->create(['player_of_match' => true]);

        $firstSeasonResult = (new LeaderboardService)->playerOfMatch($firstSeason->id);
        $secondSeasonResult = (new LeaderboardService)->playerOfMatch($secondSeason->id);

        $this->assertEquals(1, $firstSeasonResult->first()->player_of_match);
        $this->assertEquals(2, $secondSeasonResult->first()->player_of_match);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_player_of_match(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['player_of_match' => true]);

        $result = (new LeaderboardService)->playerOfMatch(null);

        $this->assertCount(1, $result);
        $this->assertEquals(2, $result->first()->player_of_match);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances_for_player_of_match(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create(['player_of_match' => true]);

        $this->assertCount(0, (new LeaderboardService)->playerOfMatch($quietSeason->id));
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_player_of_match(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(5)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            foreach ($matches->take($index + 1) as $match) {
                MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['player_of_match' => true]);
            }
        }

        $limited = (new LeaderboardService)->playerOfMatch($season->id, 3);
        $unlimited = (new LeaderboardService)->playerOfMatch($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_player_of_match(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['player_of_match' => true]);

        $result = (new LeaderboardService)->playerOfMatch($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(1, $result->first()->player_of_match);
    }

    public function test_it_excludes_players_without_any_appearances_for_player_of_match(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['player_of_match' => true]);

        $this->assertSame([$appeared->id], (new LeaderboardService)->playerOfMatch($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_player_of_match(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->playerOfMatch(null));
    }

    public function test_it_credits_each_player_with_the_goals_of_the_team_they_played_for_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create([
            'salmon_goals' => 3,
            'bleu_goals' => 2,
            'lemon_goals' => 1,
            'green_goals' => 4,
        ]);
        $salmon = Player::factory()->create(['forename' => 'Sam', 'surname' => 'Salmon']);
        $bleu = Player::factory()->create(['forename' => 'Ben', 'surname' => 'Bleu']);
        $lemon = Player::factory()->create(['forename' => 'Len', 'surname' => 'Lemon']);
        $green = Player::factory()->create(['forename' => 'Gus', 'surname' => 'Green']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($green)->create(['team' => 'Greens']);

        $result = (new LeaderboardService)->teamGoalsFor($season->id);

        $this->assertSame([$green->id, $salmon->id, $bleu->id, $lemon->id], $result->pluck('id')->all());
        $this->assertEquals([4, 3, 2, 1], $result->pluck('team_goals_for')->all());
    }

    public function test_it_gives_zero_to_a_player_without_a_team_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 2, 'lemon_goals' => 1, 'green_goals' => 4]);
        $teamless = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($teamless)->create(['team' => null]);

        $result = (new LeaderboardService)->teamGoalsFor($season->id);

        $this->assertCount(1, $result);
        $this->assertEquals(0, $result->first()->team_goals_for);
    }

    public function test_it_sums_a_players_team_goals_across_matches_and_ignores_matches_without_recorded_goals_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => null, 'lemon_goals' => 5, 'green_goals' => null]);
        $thirdMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 4, 'bleu_goals' => null, 'lemon_goals' => null, 'green_goals' => 1]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($thirdMatch, 'match')->for($season)->for($player)->create(['team' => 'Lemons']);

        $result = (new LeaderboardService)->teamGoalsFor($season->id);

        $this->assertEquals(5, $result->first()->team_goals_for);
    }

    public function test_it_orders_ties_by_surname_then_forename_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => 2, 'lemon_goals' => 2, 'green_goals' => 2]);
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        foreach ([$zoe, $alice, $carl] as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        }

        $result = (new LeaderboardService)->teamGoalsFor($season->id);

        $this->assertSame([$carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_total_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3]);
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $row = (new LeaderboardService)->teamGoalsFor($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(3, $row->team_goals_for);
    }

    public function test_it_only_counts_the_given_season_for_team_goals_for(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 3]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $firstSeasonResult = (new LeaderboardService)->teamGoalsFor($firstSeason->id);
        $secondSeasonResult = (new LeaderboardService)->teamGoalsFor($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->team_goals_for);
        $this->assertEquals(3, $secondSeasonResult->first()->team_goals_for);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_team_goals_for(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 3]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $result = (new LeaderboardService)->teamGoalsFor(null);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->team_goals_for);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => $index + 1]);
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        }

        $limited = (new LeaderboardService)->teamGoalsFor($season->id, 3);
        $unlimited = (new LeaderboardService)->teamGoalsFor($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2]);
        $secondMatch = FootballMatch::factory()->for($season)->create(['bleu_goals' => 7]);
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['team' => 'Les Bleus']);

        $result = (new LeaderboardService)->teamGoalsFor($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(2, $result->first()->team_goals_for);
    }

    public function test_it_excludes_players_without_any_appearances_for_team_goals_for(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2]);
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['team' => 'Les Bleus']);

        $this->assertSame([$appeared->id], (new LeaderboardService)->teamGoalsFor($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_team_goals_for(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->teamGoalsFor(null));
    }

    public function test_it_orders_players_by_matches_played_then_surname_then_forename_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(3)->create();
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        foreach ($matches as $match) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create();
        }
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($zoe)->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($alice)->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($carl)->create();

        $result = (new LeaderboardService)->matchesPlayed($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertSame([3, 1, 1, 1], $result->pluck('played')->all());
    }

    public function test_it_returns_the_player_name_id_and_played_percentage_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(4)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();

        $row = (new LeaderboardService)->matchesPlayed($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertSame(1, $row->played);
        $this->assertEquals(25.0, $row->played_pct);
    }

    public function test_it_calculates_the_played_percentage_of_all_matches_in_the_season_rounded_to_one_decimal_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(3)->create();
        $twice = Player::factory()->create();
        $once = Player::factory()->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($twice)->create();
        MatchPlayer::factory()->played()->for($matches[1], 'match')->for($season)->for($twice)->create();
        MatchPlayer::factory()->played()->for($matches[2], 'match')->for($season)->for($once)->create();

        $result = (new LeaderboardService)->matchesPlayed($season->id);

        $this->assertEquals([66.7, 33.3], $result->pluck('played_pct')->all());
    }

    public function test_it_counts_matches_without_any_appearances_in_the_total_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(5)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();

        $result = (new LeaderboardService)->matchesPlayed($season->id);

        $this->assertEquals(20.0, $result->first()->played_pct);
    }

    public function test_it_only_counts_the_given_season_for_appearances_and_the_total_for_matches_played(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatches = FootballMatch::factory()->for($firstSeason)->count(2)->create();
        $secondMatches = FootballMatch::factory()->for($secondSeason)->count(4)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatches[0], 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatches[0], 'match')->for($secondSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatches[1], 'match')->for($secondSeason)->for($player)->create();

        $firstSeasonRow = (new LeaderboardService)->matchesPlayed($firstSeason->id)->first();
        $secondSeasonRow = (new LeaderboardService)->matchesPlayed($secondSeason->id)->first();

        $this->assertSame(1, $firstSeasonRow->played);
        $this->assertEquals(50.0, $firstSeasonRow->played_pct);
        $this->assertSame(2, $secondSeasonRow->played);
        $this->assertEquals(50.0, $secondSeasonRow->played_pct);
    }

    public function test_it_counts_every_season_when_the_season_is_all_for_matches_played(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatches = FootballMatch::factory()->for($firstSeason)->count(2)->create();
        $secondMatches = FootballMatch::factory()->for($secondSeason)->count(2)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatches[0], 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatches[0], 'match')->for($secondSeason)->for($player)->create();

        $result = (new LeaderboardService)->matchesPlayed(null);

        $this->assertCount(1, $result);
        $this->assertSame(2, $result->first()->played);
        $this->assertEquals(50.0, $result->first()->played_pct);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances_for_matches_played(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create();

        $this->assertCount(0, (new LeaderboardService)->matchesPlayed($quietSeason->id));
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(5)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            foreach ($matches->take($index + 1) as $match) {
                MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
            }
        }

        $limited = (new LeaderboardService)->matchesPlayed($season->id, 3);
        $unlimited = (new LeaderboardService)->matchesPlayed($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(2)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->reserve()->for($matches[1], 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->reserve()->for($matches[1], 'match')->for($season)->for($reserveOnly)->create();

        $result = (new LeaderboardService)->matchesPlayed($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertSame(1, $result->first()->played);
        $this->assertEquals(50.0, $result->first()->played_pct);
    }

    public function test_it_excludes_players_without_any_appearances_for_matches_played(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create();

        $this->assertSame([$appeared->id], (new LeaderboardService)->matchesPlayed($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played_for_matches_played(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new LeaderboardService)->matchesPlayed(null));
    }

    public function test_it_routes_each_stat_key_to_its_leaderboard(): void
    {
        $service = new LeaderboardService;
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $striker = Player::factory()->create(['forename' => 'Sam', 'surname' => 'Striker']);
        $playmaker = Player::factory()->create(['forename' => 'Pat', 'surname' => 'Playmaker']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($striker)->create(['team' => 'Salmons', 'goals' => 3, 'assists' => 0, 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($playmaker)->create(['team' => 'Les Bleus', 'goals' => 0, 'assists' => 2, 'player_of_match' => false]);

        $expected = [
            'goals' => $service->goals($season->id),
            'assists' => $service->assists($season->id),
            'goal_involvements' => $service->goalInvolvements($season->id),
            'goal_difference' => $service->goalDifference($season->id),
            'player_of_match' => $service->playerOfMatch($season->id),
            'team_goals_for' => $service->teamGoalsFor($season->id),
            'matches_played' => $service->matchesPlayed($season->id),
        ];

        foreach ($expected as $stat => $leaderboard) {
            $this->assertEquals($leaderboard, $service->forStat($stat, $season->id), "Stat {$stat} was routed to the wrong leaderboard.");
        }
    }

    public function test_it_defaults_to_every_season_with_no_limit_when_routing_a_stat(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $first = Player::factory()->create();
        $second = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($first)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($second)->create(['goals' => 1]);

        $result = (new LeaderboardService)->forStat('goals');

        $this->assertSame([$first->id, $second->id], $result->pluck('id')->all());
    }

    public function test_it_passes_the_season_and_limit_through_when_routing_a_stat(): void
    {
        $season = Season::factory()->create();
        $otherSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($otherSeason)->create();
        $top = Player::factory()->create();
        $runnerUp = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($top)->create(['goals' => 4]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($runnerUp)->create(['goals' => 3]);
        MatchPlayer::factory()->played()->for($otherMatch, 'match')->for($otherSeason)->for($runnerUp)->create(['goals' => 9]);

        $result = (new LeaderboardService)->forStat('goals', $season->id, 1);

        $this->assertSame([$top->id], $result->pluck('id')->all());
    }

    public function test_it_throws_for_an_unknown_stat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown leaderboard stat: not_a_stat');

        (new LeaderboardService)->forStat('not_a_stat');
    }
}
