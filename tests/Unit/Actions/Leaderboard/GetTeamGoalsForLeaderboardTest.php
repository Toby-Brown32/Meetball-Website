<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetTeamGoalsForLeaderboard;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetTeamGoalsForLeaderboardTest extends TestCase
{
    public function test_it_credits_each_player_with_the_goals_of_the_team_they_played_for(): void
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

        $result = (new GetTeamGoalsForLeaderboard)($season->id);

        $this->assertSame([$green->id, $salmon->id, $bleu->id, $lemon->id], $result->pluck('id')->all());
        $this->assertEquals([4, 3, 2, 1], $result->pluck('team_goals_for')->all());
    }

    public function test_it_gives_zero_to_a_player_without_a_team(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 2, 'lemon_goals' => 1, 'green_goals' => 4]);
        $teamless = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($teamless)->create(['team' => null]);

        $result = (new GetTeamGoalsForLeaderboard)($season->id);

        $this->assertCount(1, $result);
        $this->assertEquals(0, $result->first()->team_goals_for);
    }

    public function test_it_sums_a_players_team_goals_across_matches_and_ignores_matches_without_recorded_goals(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => null, 'lemon_goals' => 5, 'green_goals' => null]);
        $thirdMatch = FootballMatch::factory()->for($season)->create(['salmon_goals' => 4, 'bleu_goals' => null, 'lemon_goals' => null, 'green_goals' => 1]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($thirdMatch, 'match')->for($season)->for($player)->create(['team' => 'Lemons']);

        $result = (new GetTeamGoalsForLeaderboard)($season->id);

        $this->assertEquals(5, $result->first()->team_goals_for);
    }

    public function test_it_orders_ties_by_surname_then_forename(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => 2, 'lemon_goals' => 2, 'green_goals' => 2]);
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $carl = Player::factory()->create(['forename' => 'Carl', 'surname' => 'Brown']);
        foreach ([$zoe, $alice, $carl] as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        }

        $result = (new GetTeamGoalsForLeaderboard)($season->id);

        $this->assertSame([$carl->id, $alice->id, $zoe->id], $result->pluck('id')->all());
    }

    public function test_it_returns_the_player_name_and_id_with_the_total(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3]);
        $player = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $row = (new GetTeamGoalsForLeaderboard)($season->id)->first();

        $this->assertSame($player->id, $row->id);
        $this->assertSame('Alice', $row->forename);
        $this->assertSame('Smith', $row->surname);
        $this->assertEquals(3, $row->team_goals_for);
    }

    public function test_it_only_counts_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 3]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $firstSeasonResult = (new GetTeamGoalsForLeaderboard)($firstSeason->id);
        $secondSeasonResult = (new GetTeamGoalsForLeaderboard)($secondSeason->id);

        $this->assertEquals(2, $firstSeasonResult->first()->team_goals_for);
        $this->assertEquals(3, $secondSeasonResult->first()->team_goals_for);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 3]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $result = (new GetTeamGoalsForLeaderboard)('all');

        $this->assertCount(1, $result);
        $this->assertEquals(5, $result->first()->team_goals_for);
    }

    public function test_it_returns_only_the_top_rows_when_a_limit_is_given(): void
    {
        $season = Season::factory()->create();
        $players = Player::factory()->count(5)->create();
        foreach ($players as $index => $player) {
            $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => $index + 1]);
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        }

        $limited = (new GetTeamGoalsForLeaderboard)($season->id, 3);
        $unlimited = (new GetTeamGoalsForLeaderboard)($season->id);

        $this->assertSame($players->reverse()->take(3)->pluck('id')->values()->all(), $limited->pluck('id')->all());
        $this->assertCount(5, $unlimited);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2]);
        $secondMatch = FootballMatch::factory()->for($season)->create(['bleu_goals' => 7]);
        $player = Player::factory()->create();
        $reserveOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($secondMatch, 'match')->for($season)->for($reserveOnly)->create(['team' => 'Les Bleus']);

        $result = (new GetTeamGoalsForLeaderboard)($season->id);

        $this->assertSame([$player->id], $result->pluck('id')->all());
        $this->assertEquals(2, $result->first()->team_goals_for);
    }

    public function test_it_excludes_players_without_any_appearances(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2]);
        $appeared = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['team' => 'Les Bleus']);

        $this->assertSame([$appeared->id], (new GetTeamGoalsForLeaderboard)($season->id)->pluck('id')->all());
    }

    public function test_it_returns_an_empty_collection_when_nobody_has_played(): void
    {
        Player::factory()->count(3)->create();

        $this->assertCount(0, (new GetTeamGoalsForLeaderboard)('all'));
    }
}
