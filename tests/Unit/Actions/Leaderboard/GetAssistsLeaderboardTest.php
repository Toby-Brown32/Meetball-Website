<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetAssistsLeaderboard;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetAssistsLeaderboardTest extends TestCase
{
    public function test_it_orders_players_by_assists_then_surname_then_forename(): void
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

        $result = (new GetAssistsLeaderboard)($season->id);

        $this->assertSame([$bob->id, $carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
        $this->assertEquals([5, 2, 2, 2], $result->pluck('assists')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_stat(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['assists' => 3]);

        $row = (new GetAssistsLeaderboard)($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(3, $row->assists);
    }

    public function test_it_sums_a_players_assists_across_matches(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create(['assists' => 3]);

        $result = (new GetAssistsLeaderboard)($season->id);

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->assists);
    }

    public function test_it_only_counts_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['assists' => 3]);

        $firstSeasonResult = (new GetAssistsLeaderboard)($firstSeason->id);
        $secondSeasonResult = (new GetAssistsLeaderboard)($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->assists);
        $this->assertEquals(3, $secondSeasonResult->first()->assists);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['assists' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['assists' => 3]);

        $result = (new GetAssistsLeaderboard)('all');

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->assists);
    }

    public function test_it_returns_nothing_for_a_season_without_appearances(): void
    {
        $busySeason = Season::factory()->create();
        $quietSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($busySeason)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($busySeason)->for(Player::factory()->create())->create(['assists' => 3]);

        $result = (new GetAssistsLeaderboard)($quietSeason->id);

        $this->assertCount(0, $result);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['assists' => $index + 1]);
        }

        $limited = (new GetAssistsLeaderboard)($season->id, 3);
        $unlimited = (new GetAssistsLeaderboard)($season->id);
        $nullLimit = (new GetAssistsLeaderboard)($season->id, null);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
        $this->assertCount(5, $nullLimit);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['assists' => 1]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['assists' => 9]);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['assists' => 9]);

        $result = (new GetAssistsLeaderboard)($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(1, $result->first()->assists);
    }

    public function test_it_excludes_players_without_any_appearances(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['assists' => 2]);

        $result = (new GetAssistsLeaderboard)($season->id);

        $this->assertSame([$appeared->id], $result->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new GetAssistsLeaderboard)('all'));
    }
}
