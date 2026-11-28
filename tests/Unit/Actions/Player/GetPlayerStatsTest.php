<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\GetPlayerStats;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class GetPlayerStatsTest extends TestCase
{
    public function test_it_combines_aggregate_special_and_missed_match_stats_for_a_season(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $cleanSheetWin = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null, 'player_of_match_id' => $player->id]);
        $hattrickWin = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 3, 'lemon_goals' => null, 'green_goals' => null, 'player_of_match_id' => null]);
        $braceDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 2, 'lemon_goals' => null, 'green_goals' => null, 'player_of_match_id' => null]);
        $missed = FootballMatch::factory()->for($season)->create(['bleu_goals' => 0, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null, 'player_of_match_id' => null]);
        MatchPlayer::factory()->played()->for($cleanSheetWin, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 1]);
        MatchPlayer::factory()->played()->for($hattrickWin, 'match')->for($season)->for($player)->create(['team' => 'Salmons', 'goals' => 3]);
        MatchPlayer::factory()->played()->for($braceDraw, 'match')->for($season)->for($player)->create(['team' => 'Salmons', 'goals' => 2]);
        MatchPlayer::factory()->reserve()->for($missed, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        $stats = (new GetPlayerStats)($player, $season->id);

        $this->assertSame(3, $stats['matches_played']);
        $this->assertSame(6, $stats['player_goals']);
        $this->assertSame(0, $stats['player_assists']);
        $this->assertSame(2, $stats['wins']);
        $this->assertSame(1, $stats['draws']);
        $this->assertSame(0, $stats['losses']);
        $this->assertSame(7, $stats['points']);
        $this->assertSame(7, $stats['team_goals_for']);
        $this->assertSame(3, $stats['team_goals_against']);
        $this->assertSame(4, $stats['team_goal_difference']);
        $this->assertEquals(75.0, $stats['played_pct']);
        $this->assertEquals(2.33, $stats['points_per_game']);
        $this->assertEquals(200.0, $stats['goals_to_game_pct']);
        $this->assertSame(1, $stats['matches_missed']);
        $this->assertSame(1, $stats['clean_sheets']);
        $this->assertSame(1, $stats['hattricks']);
        $this->assertSame(1, $stats['braces']);
        $this->assertSame(1, $stats['player_of_match']);
    }

    public function test_it_returns_the_full_set_of_stat_keys(): void
    {
        $player = Player::factory()->create();

        $stats = (new GetPlayerStats)($player);

        $this->assertEqualsCanonicalizing([
            'matches_played', 'team_goals_for', 'team_goals_against', 'player_goals', 'player_assists',
            'wins', 'draws', 'losses', 'points', 'played_pct', 'points_per_game', 'team_goal_difference',
            'goals_to_game_pct', 'assists_to_game_pct', 'pct_team_goals', 'pct_team_assists',
            'clean_sheets', 'hattricks', 'braces', 'player_of_match', 'matches_missed',
        ], array_keys($stats));
    }

    public function test_it_returns_zeros_for_a_player_with_no_appearances(): void
    {
        $player = Player::factory()->create();
        FootballMatch::factory()->create();

        $stats = (new GetPlayerStats)($player);

        $this->assertSame(0, $stats['matches_played']);
        $this->assertSame(0, $stats['points']);
        $this->assertSame(0, $stats['matches_missed']);
        $this->assertSame(0, $stats['clean_sheets']);
        $this->assertEquals(0, $stats['played_pct']);
    }

    public function test_it_scopes_every_stat_to_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 0, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $missedMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus', 'goals' => 2, 'assists' => 1]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]);
        MatchPlayer::factory()->reserve()->for($missedMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $firstSeasonStats = (new GetPlayerStats)($player, $firstSeason->id);
        $secondSeasonStats = (new GetPlayerStats)($player, $secondSeason->id);

        $this->assertSame(1, $firstSeasonStats['matches_played']);
        $this->assertSame(2, $firstSeasonStats['player_goals']);
        $this->assertSame(1, $firstSeasonStats['player_assists']);
        $this->assertSame(3, $firstSeasonStats['points']);
        $this->assertSame(0, $firstSeasonStats['matches_missed']);
        $this->assertSame(1, $secondSeasonStats['matches_played']);
        $this->assertSame(0, $secondSeasonStats['player_goals']);
        $this->assertSame(0, $secondSeasonStats['points']);
        $this->assertSame(1, $secondSeasonStats['matches_missed']);
    }

    public function test_it_combines_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $missedMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus', 'goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus', 'goals' => 1]);
        MatchPlayer::factory()->reserve()->for($missedMatch, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($missedMatch, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $stats = (new GetPlayerStats)($player, 'all');

        $this->assertSame(2, $stats['matches_played']);
        $this->assertSame(3, $stats['player_goals']);
        $this->assertSame(4, $stats['points']);
        $this->assertSame(2, $stats['matches_missed']);
        $this->assertEquals(66.7, $stats['played_pct']);
    }

    public function test_it_ignores_other_players_appearances(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $teammate = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 1]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($teammate)->create(['team' => 'Les Bleus', 'goals' => 5, 'assists' => 4]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($teammate)->create(['team' => 'Les Bleus']);

        $stats = (new GetPlayerStats)($player, $season->id);

        $this->assertSame(1, $stats['matches_played']);
        $this->assertSame(1, $stats['player_goals']);
        $this->assertSame(0, $stats['player_assists']);
        $this->assertSame(0, $stats['matches_missed']);
        $this->assertSame(0, $stats['hattricks']);
    }
}
