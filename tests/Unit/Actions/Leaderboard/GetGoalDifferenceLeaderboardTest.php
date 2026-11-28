<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetGoalDifferenceLeaderboard;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetGoalDifferenceLeaderboardTest extends TestCase
{
    public function test_it_calculates_goals_for_against_and_difference_per_player(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $salmon = Player::factory()->create();
        $bleu = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);

        $result = (new GetGoalDifferenceLeaderboard)($season->id);

        $this->assertSame([$salmon->id, $bleu->id], $result->pluck('id')->all());
        $this->assertEquals([3, 1], $result->pluck('team_goals_for')->all());
        $this->assertEquals([1, 3], $result->pluck('team_goals_against')->all());
        $this->assertEquals([2, -2], $result->pluck('goal_difference')->all());
    }

    public function test_it_works_out_each_matchs_difference_for_every_team_colour(): void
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

        $result = (new GetGoalDifferenceLeaderboard)($season->id)->keyBy('id');

        $this->assertEquals(1 - 9, $result[$salmon->id]->goal_difference);
        $this->assertEquals(2 - 8, $result[$bleu->id]->goal_difference);
        $this->assertEquals(3 - 7, $result[$lemon->id]->goal_difference);
        $this->assertEquals(4 - 6, $result[$green->id]->goal_difference);
    }

    public function test_it_sums_a_players_difference_across_matches(): void
    {
        $season = Season::factory()->create();
        $won = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $lost = FootballMatch::factory()->for($season)->create(['salmon_goals' => 0, 'bleu_goals' => null, 'lemon_goals' => 2, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($won, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($lost, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $row = (new GetGoalDifferenceLeaderboard)($season->id)->first();

        $this->assertEquals(3, $row->team_goals_for);
        $this->assertEquals(3, $row->team_goals_against);
        $this->assertEquals(0, $row->goal_difference);
    }

    public function test_it_treats_a_player_without_a_team_as_scoring_nothing_for(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => null]);

        $row = (new GetGoalDifferenceLeaderboard)($season->id)->first();

        $this->assertEquals(0, $row->team_goals_for);
        $this->assertEquals(4, $row->team_goals_against);
        $this->assertEquals(-4, $row->goal_difference);
    }

    public function test_it_orders_by_difference_then_surname_then_forename(): void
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

        $result = (new GetGoalDifferenceLeaderboard)($season->id);

        $this->assertSame([$lemon->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([1, -5, -5, -5], $result->pluck('goal_difference')->all());
    }

    public function test_it_returns_the_player_name_and_id(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $row = (new GetGoalDifferenceLeaderboard)($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
    }

    public function test_it_only_counts_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['salmon_goals' => 5, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Salmons']);

        $firstSeasonResult = (new GetGoalDifferenceLeaderboard)($firstSeason->id);
        $secondSeasonResult = (new GetGoalDifferenceLeaderboard)($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->goal_difference);
        $this->assertEquals(4, $secondSeasonResult->first()->goal_difference);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['salmon_goals' => 5, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Salmons']);

        $result = (new GetGoalDifferenceLeaderboard)('all');

        $this->assertCount(1, $result);
        $this->assertEquals(6, $result->first()->goal_difference);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given(): void
    {
        $season = Season::factory()->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => $index + 1, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        }

        $limited = (new GetGoalDifferenceLeaderboard)($season->id, 3);
        $unlimited = (new GetGoalDifferenceLeaderboard)($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play(): void
    {
        $season = Season::factory()->create();
        $playedMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $reserveMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 9, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($playedMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($reserveMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($reserveMatch, 'match')->for($season)->for($reserveOnly)->create(['team' => 'Salmons']);

        $result = (new GetGoalDifferenceLeaderboard)($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(2, $result->first()->goal_difference);
    }

    public function test_it_excludes_players_without_any_appearances(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'bleu_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['team' => 'Salmons']);

        $this->assertSame([$appeared->id], (new GetGoalDifferenceLeaderboard)($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new GetGoalDifferenceLeaderboard)('all'));
    }
}
