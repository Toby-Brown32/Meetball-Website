<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetMatchesPlayedLeaderboard;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetMatchesPlayedLeaderboardTest extends TestCase
{
    public function test_it_orders_players_by_matches_played_then_surname_then_forename(): void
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

        $result = (new GetMatchesPlayedLeaderboard)($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertSame([3, 1, 1, 1], $result->pluck('played')->all());
    }

    public function test_it_returns_the_player_name_id_and_played_percentage(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(4)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();

        $row = (new GetMatchesPlayedLeaderboard)($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertSame(1, $row->played);
        $this->assertEquals(25.0, $row->played_pct);
    }

    public function test_it_calculates_the_played_percentage_of_all_matches_in_the_season_rounded_to_one_decimal(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(3)->create();
        $twice = Player::factory()->create();
        $once = Player::factory()->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($twice)->create();
        MatchPlayer::factory()->played()->for($matches[1], 'match')->for($season)->for($twice)->create();
        MatchPlayer::factory()->played()->for($matches[2], 'match')->for($season)->for($once)->create();

        $result = (new GetMatchesPlayedLeaderboard)($season->id);

        $this->assertEquals([66.7, 33.3], $result->pluck('played_pct')->all());
    }

    public function test_it_counts_matches_without_any_appearances_in_the_total(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(5)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();

        $result = (new GetMatchesPlayedLeaderboard)($season->id);

        $this->assertEquals(20.0, $result->first()->played_pct);
    }

    public function test_it_only_counts_the_given_season_for_appearances_and_the_total(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatches = FootballMatch::factory()->for($firstSeason)->count(2)->create();
        $secondMatches = FootballMatch::factory()->for($secondSeason)->count(4)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatches[0], 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatches[0], 'match')->for($secondSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatches[1], 'match')->for($secondSeason)->for($player)->create();

        $firstSeasonRow = (new GetMatchesPlayedLeaderboard)($firstSeason->id)->first();
        $secondSeasonRow = (new GetMatchesPlayedLeaderboard)($secondSeason->id)->first();

        $this->assertSame(1, $firstSeasonRow->played);
        $this->assertEquals(50.0, $firstSeasonRow->played_pct);
        $this->assertSame(2, $secondSeasonRow->played);
        $this->assertEquals(50.0, $secondSeasonRow->played_pct);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatches = FootballMatch::factory()->for($firstSeason)->count(2)->create();
        $secondMatches = FootballMatch::factory()->for($secondSeason)->count(2)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatches[0], 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatches[0], 'match')->for($secondSeason)->for($player)->create();

        $result = (new GetMatchesPlayedLeaderboard)('all');

        $this->assertCount(1, $result);
        $this->assertSame(2, $result->first()->played);
        $this->assertEquals(50.0, $result->first()->played_pct);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create();

        $this->assertCount(0, (new GetMatchesPlayedLeaderboard)($quietSeason->id));
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(5)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            foreach ($matches->take($index + 1) as $match) {
                MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
            }
        }

        $limited = (new GetMatchesPlayedLeaderboard)($season->id, 3);
        $unlimited = (new GetMatchesPlayedLeaderboard)($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(2)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->reserve()->for($matches[1], 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->reserve()->for($matches[1], 'match')->for($season)->for($reserveOnly)->create();

        $result = (new GetMatchesPlayedLeaderboard)($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertSame(1, $result->first()->played);
        $this->assertEquals(50.0, $result->first()->played_pct);
    }

    public function test_it_excludes_players_without_any_appearances(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create();

        $this->assertSame([$appeared->id], (new GetMatchesPlayedLeaderboard)($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new GetMatchesPlayedLeaderboard)('all'));
    }
}
