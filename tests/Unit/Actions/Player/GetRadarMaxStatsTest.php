<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\GetRadarMaxStats;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetRadarMaxStatsTest extends TestCase
{
    public function test_it_returns_the_five_radar_keys(): void
    {
        $maxStats = (new GetRadarMaxStats)('all');

        $this->assertSame(
            ['player_goals', 'player_assists', 'matches_played', 'player_of_match', 'points_per_game'],
            array_keys($maxStats),
        );
    }

    public function test_it_falls_back_to_one_for_every_stat_when_nobody_has_played(): void
    {
        $maxStats = (new GetRadarMaxStats)('all');

        foreach ($maxStats as $value) {
            $this->assertEquals(1, $value);
        }
    }

    public function test_it_returns_the_highest_total_for_each_stat_across_players(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $scorer = Player::factory()->create();
        $creator = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($scorer)->create(['goals' => 3, 'assists' => 1, 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($scorer)->create(['goals' => 2, 'assists' => 0, 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($creator)->create(['goals' => 1, 'assists' => 4, 'player_of_match' => false]);

        $maxStats = (new GetRadarMaxStats)($season->id);

        $this->assertEquals(5, $maxStats['player_goals']);
        $this->assertEquals(4, $maxStats['player_assists']);
        $this->assertEquals(2, $maxStats['matches_played']);
        $this->assertEquals(2, $maxStats['player_of_match']);
    }

    public function test_it_only_looks_at_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2, 'assists' => 1]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 7, 'assists' => 6]);

        $firstSeasonMax = (new GetRadarMaxStats)($firstSeason->id);
        $allSeasonsMax = (new GetRadarMaxStats)('all');

        $this->assertEquals(2, $firstSeasonMax['player_goals']);
        $this->assertEquals(1, $firstSeasonMax['player_assists']);
        $this->assertEquals(1, $firstSeasonMax['matches_played']);
        $this->assertEquals(9, $allSeasonsMax['player_goals']);
        $this->assertEquals(7, $allSeasonsMax['player_assists']);
        $this->assertEquals(2, $allSeasonsMax['matches_played']);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => 1, 'assists' => 1]);
        MatchPlayer::factory()->reserve()->for($otherMatch, 'match')->for($season)->for($player)->create(['goals' => 9, 'assists' => 9, 'player_of_match' => true]);

        $maxStats = (new GetRadarMaxStats)($season->id);

        $this->assertEquals(1, $maxStats['player_goals']);
        $this->assertEquals(1, $maxStats['player_assists']);
        $this->assertEquals(1, $maxStats['matches_played']);
        $this->assertEquals(1, $maxStats['player_of_match']);
    }

    public function test_it_replaces_a_zero_maximum_with_one_to_avoid_dividing_by_zero(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create();

        $maxStats = (new GetRadarMaxStats)($season->id);

        $this->assertEquals(1, $maxStats['player_goals']);
        $this->assertEquals(1, $maxStats['player_assists']);
        $this->assertEquals(1, $maxStats['player_of_match']);
        $this->assertEquals(2, $maxStats['matches_played']);
    }

    public function test_it_returns_the_highest_points_per_game_where_a_win_is_three_and_a_draw_is_one(): void
    {
        $season = Season::factory()->create();
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $draw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $winAndDraw = Player::factory()->create();
        $drawOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($winAndDraw)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($winAndDraw)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($drawOnly)->create(['team' => 'Salmons']);

        $maxStats = (new GetRadarMaxStats)($season->id);

        $this->assertEquals(2.0, $maxStats['points_per_game']);
    }

    public function test_it_averages_points_over_wins_and_losses(): void
    {
        $season = Season::factory()->create();
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $winner = Player::factory()->create();
        $loser = Player::factory()->create();
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($winner)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($loser)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $maxStats = (new GetRadarMaxStats)($season->id);

        $this->assertEquals(3.0, $maxStats['points_per_game']);
    }

    public function test_it_ignores_reserve_appearances_when_working_out_points_per_game(): void
    {
        $season = Season::factory()->create();
        $draw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($win, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        $maxStats = (new GetRadarMaxStats)($season->id);

        $this->assertEquals(1.0, $maxStats['points_per_game']);
    }

    public function test_it_only_uses_the_given_season_for_points_per_game(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $draw = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $win = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($draw, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $firstSeasonMax = (new GetRadarMaxStats)($firstSeason->id);
        $allSeasonsMax = (new GetRadarMaxStats)('all');

        $this->assertEquals(1.0, $firstSeasonMax['points_per_game']);
        $this->assertEquals(2.0, $allSeasonsMax['points_per_game']);
    }
}
