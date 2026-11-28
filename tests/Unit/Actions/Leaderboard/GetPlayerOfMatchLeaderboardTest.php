<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetPlayerOfMatchLeaderboard;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetPlayerOfMatchLeaderboardTest extends TestCase
{
    public function test_it_orders_players_by_player_of_match_awards_then_surname_then_forename(): void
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

        $result = (new GetPlayerOfMatchLeaderboard)($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([3, 1, 1, 1], $result->pluck('player_of_match')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_count(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['player_of_match' => true]);

        $row = (new GetPlayerOfMatchLeaderboard)($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(1, $row->player_of_match);
    }

    public function test_it_includes_players_who_played_but_never_won_with_a_zero_count(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $winner = Player::factory()->create();
        $loser = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($winner)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($loser)->create(['player_of_match' => false]);

        $result = (new GetPlayerOfMatchLeaderboard)($season->id);

        $this->assertSame([$winner->id, $loser->id], $result->pluck('id')->all());
        $this->assertEquals([1, 0], $result->pluck('player_of_match')->all());
    }

    public function test_it_only_counts_the_given_season(): void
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

        $firstSeasonResult = (new GetPlayerOfMatchLeaderboard)($firstSeason->id);
        $secondSeasonResult = (new GetPlayerOfMatchLeaderboard)($secondSeason->id);

        $this->assertEquals(1, $firstSeasonResult->first()->player_of_match);
        $this->assertEquals(2, $secondSeasonResult->first()->player_of_match);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['player_of_match' => true]);

        $result = (new GetPlayerOfMatchLeaderboard)('all');

        $this->assertCount(1, $result);
        $this->assertEquals(2, $result->first()->player_of_match);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create(['player_of_match' => true]);

        $this->assertCount(0, (new GetPlayerOfMatchLeaderboard)($quietSeason->id));
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(5)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            foreach ($matches->take($index + 1) as $match) {
                MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['player_of_match' => true]);
            }
        }

        $limited = (new GetPlayerOfMatchLeaderboard)($season->id, 3);
        $unlimited = (new GetPlayerOfMatchLeaderboard)($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['player_of_match' => true]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['player_of_match' => true]);

        $result = (new GetPlayerOfMatchLeaderboard)($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(1, $result->first()->player_of_match);
    }

    public function test_it_excludes_players_without_any_appearances(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['player_of_match' => true]);

        $this->assertSame([$appeared->id], (new GetPlayerOfMatchLeaderboard)($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new GetPlayerOfMatchLeaderboard)('all'));
    }
}
