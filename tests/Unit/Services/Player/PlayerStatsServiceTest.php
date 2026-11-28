<?php

namespace Tests\Unit\Services\Player;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\Player\PlayerStatsService;
use Tests\TestCase;

class PlayerStatsServiceTest extends TestCase
{
    private function score(array $goals): object
    {
        return (object) array_merge(
            ['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null],
            $goals,
        );
    }

    public function test_it_returns_all_zero_stats_in_a_fixed_shape_when_there_are_no_appearances_for_aggregate_stats(): void
    {
        $result = (new PlayerStatsService)->aggregateStats(collect(), [], (object) ['id' => 1]);

        $this->assertSame([
            'matches_played' => 0,
            'team_goals_for' => 0,
            'team_goals_against' => 0,
            'player_goals' => 0,
            'player_assists' => 0,
            'wins' => 0,
            'draws' => 0,
            'losses' => 0,
            'points' => 0,
            'played_pct' => 0,
            'points_per_game' => 0,
            'team_goal_difference' => 0,
            'goals_to_game_pct' => 0,
            'assists_to_game_pct' => 0,
            'pct_team_goals' => 0,
            'pct_team_assists' => 0,
        ], $result);
    }

    public function test_it_calculates_a_win_for_aggregate_stats(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create();
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 2, 'assists' => 1]]);
        $matches = [1 => $this->score(['bleu_goals' => 2, 'salmon_goals' => 1])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1], $season->id);

        $this->assertSame(1, $stats['matches_played']);
        $this->assertSame(2, $stats['team_goals_for']);
        $this->assertSame(1, $stats['team_goals_against']);
        $this->assertSame(1, $stats['team_goal_difference']);
        $this->assertSame(2, $stats['player_goals']);
        $this->assertSame(1, $stats['player_assists']);
        $this->assertSame([1, 0, 0, 3], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
        $this->assertEquals(100.0, $stats['played_pct']);
        $this->assertEquals(3.0, $stats['points_per_game']);
        $this->assertEquals(200.0, $stats['goals_to_game_pct']);
        $this->assertEquals(100.0, $stats['assists_to_game_pct']);
    }

    public function test_it_calculates_a_draw_for_aggregate_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 1, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 1, 'salmon_goals' => 1])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame([0, 1, 0, 1], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
        $this->assertSame(0, $stats['team_goal_difference']);
    }

    public function test_it_calculates_a_loss_for_aggregate_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 0, 'salmon_goals' => 2])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame([0, 0, 1, 0], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
        $this->assertSame(-2, $stats['team_goal_difference']);
    }

    public function test_it_totals_several_matches_and_rounds_the_derived_percentages_for_aggregate_stats(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->count(4)->create();
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 1, 'assists' => 0],
            (object) ['match_id' => 2, 'team' => 'Salmons', 'goals' => 0, 'assists' => 0],
            (object) ['match_id' => 3, 'team' => 'Salmons', 'goals' => 0, 'assists' => 0],
        ]);
        $matches = [
            1 => $this->score(['salmon_goals' => 3, 'bleu_goals' => 1]),
            2 => $this->score(['salmon_goals' => 1, 'bleu_goals' => 1]),
            3 => $this->score(['salmon_goals' => 0, 'bleu_goals' => 2]),
        ];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1], $season->id);

        $this->assertSame([1, 1, 1], [$stats['wins'], $stats['draws'], $stats['losses']]);
        $this->assertSame(4, $stats['points']);
        $this->assertSame(4, $stats['team_goals_for']);
        $this->assertSame(4, $stats['team_goals_against']);
        $this->assertEquals(75.0, $stats['played_pct']);
        $this->assertEquals(1.33, $stats['points_per_game']);
        $this->assertEquals(33.3, $stats['goals_to_game_pct']);
        $this->assertEquals(0.0, $stats['assists_to_game_pct']);
    }

    public function test_it_calculates_the_played_percentage_against_the_given_seasons_matches_for_aggregate_stats(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        FootballMatch::factory()->for($firstSeason)->count(2)->create();
        FootballMatch::factory()->for($secondSeason)->count(2)->create();
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 1, 'salmon_goals' => 0])];

        $firstSeasonStats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1], $firstSeason->id);
        $allSeasonsStats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1], null);
        $defaultStats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertEquals(50.0, $firstSeasonStats['played_pct']);
        $this->assertEquals(25.0, $allSeasonsStats['played_pct']);
        $this->assertEquals(25.0, $defaultStats['played_pct']);
    }

    public function test_it_reports_a_zero_played_percentage_when_there_are_no_matches_in_the_season_for_aggregate_stats(): void
    {
        $emptySeason = Season::factory()->create();
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 1, 'salmon_goals' => 0])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1], $emptySeason->id);

        $this->assertSame(0, $stats['played_pct']);
    }

    public function test_it_counts_only_the_first_opponents_goals_against_in_a_multi_team_match_for_aggregate_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => 3])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(2, $stats['team_goals_for']);
        $this->assertSame(1, $stats['team_goals_against']);
        $this->assertSame(1, $stats['losses']);
    }

    public function test_it_counts_team_goals_but_no_result_when_only_one_team_has_a_score_for_aggregate_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]]);
        $matches = [1 => $this->score(['bleu_goals' => 3])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $stats['matches_played']);
        $this->assertSame(3, $stats['team_goals_for']);
        $this->assertSame(0, $stats['team_goals_against']);
        $this->assertSame([0, 0, 0, 0], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
    }

    public function test_it_counts_an_appearance_without_a_team_or_match_record_as_played_but_adds_no_results_for_aggregate_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => null, 'goals' => 1, 'assists' => 2],
            (object) ['match_id' => 9, 'team' => 'Les Bleus', 'goals' => 1, 'assists' => 0],
        ]);
        $matches = [1 => $this->score(['bleu_goals' => 2, 'salmon_goals' => 1])];

        $stats = (new PlayerStatsService)->aggregateStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(2, $stats['matches_played']);
        $this->assertSame(2, $stats['player_goals']);
        $this->assertSame(2, $stats['player_assists']);
        $this->assertSame(0, $stats['team_goals_for']);
        $this->assertSame([0, 0, 0, 0], [$stats['wins'], $stats['draws'], $stats['losses'], $stats['points']]);
    }

    public function test_it_returns_the_played_rows_and_their_matches_keyed_by_match_id_for_match_stats(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $playedMatch = FootballMatch::factory()->for($season)->create();
        $reserveMatch = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->played()->for($playedMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 2]);
        MatchPlayer::factory()->reserve()->for($reserveMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        [$matchPlayers, $matches] = (new PlayerStatsService)->matchStats($player);

        $this->assertCount(1, $matchPlayers);
        $this->assertSame($playedMatch->id, $matchPlayers->first()->match_id);
        $this->assertSame('Les Bleus', $matchPlayers->first()->team);
        $this->assertEquals(2, $matchPlayers->first()->goals);
        $this->assertSame([$playedMatch->id], $matches->keys()->all());
        $this->assertSame($playedMatch->id, $matches[$playedMatch->id]->id);
    }

    public function test_it_includes_the_match_scores_on_the_returned_matches_for_match_stats(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        [, $matches] = (new PlayerStatsService)->matchStats($player);

        $this->assertEquals(3, $matches[$match->id]->bleu_goals);
        $this->assertEquals(1, $matches[$match->id]->salmon_goals);
        $this->assertNull($matches[$match->id]->lemon_goals);
    }

    public function test_it_only_returns_rows_for_the_given_player_for_match_stats(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $teammate = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($teammate)->create();
        MatchPlayer::factory()->played()->for($otherMatch, 'match')->for($season)->for($teammate)->create();

        [$matchPlayers, $matches] = (new PlayerStatsService)->matchStats($player);

        $this->assertSame([$player->id], $matchPlayers->pluck('player_id')->all());
        $this->assertSame([$match->id], $matches->keys()->all());
    }

    public function test_it_filters_rows_and_matches_by_season_for_match_stats(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create();

        [$matchPlayers, $matches] = (new PlayerStatsService)->matchStats($player, $firstSeason->id);

        $this->assertSame([$firstMatch->id], $matchPlayers->pluck('match_id')->all());
        $this->assertSame([$firstMatch->id], $matches->keys()->all());
    }

    public function test_it_returns_every_season_when_the_season_is_all_for_match_stats(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create();

        [$matchPlayers, $matches] = (new PlayerStatsService)->matchStats($player, null);

        $this->assertCount(2, $matchPlayers);
        $this->assertEqualsCanonicalizing([$firstMatch->id, $secondMatch->id], $matches->keys()->all());
    }

    public function test_it_returns_empty_collections_for_a_player_with_no_appearances_for_match_stats(): void
    {
        $player = Player::factory()->create();
        FootballMatch::factory()->create();

        [$matchPlayers, $matches] = (new PlayerStatsService)->matchStats($player);

        $this->assertCount(0, $matchPlayers);
        $this->assertCount(0, $matches);
    }

    private function scoredMatch(array $goals, ?int $playerOfMatchId = null): object
    {
        return (object) array_merge(
            ['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null],
            $goals,
            ['player_of_match_id' => $playerOfMatchId],
        );
    }

    public function test_it_returns_zero_for_everything_without_appearances_for_special_stats(): void
    {
        $result = (new PlayerStatsService)->specialStats(collect(), [], (object) ['id' => 1]);

        $this->assertSame(['clean_sheets' => 0, 'hattricks' => 0, 'braces' => 0, 'player_of_match' => 0], $result);
    }

    public function test_it_counts_a_clean_sheet_for_salmons_when_les_bleus_score_nothing_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_salmons_against_lemons_when_les_bleus_did_not_play_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 2, 'lemon_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_les_bleus_when_salmons_score_nothing_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['bleu_goals' => 2, 'salmon_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_when_the_opponent_scored_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => 'Les Bleus', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 1]),
            2 => $this->scoredMatch(['bleu_goals' => 3, 'salmon_goals' => 2]),
        ];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_salmons_against_greens_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 2, 'green_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_lemons_when_salmons_score_nothing_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Lemons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['lemon_goals' => 2, 'salmon_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_greens_when_salmons_score_nothing_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Greens', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['green_goals' => 1, 'salmon_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_for_lemons_or_greens_when_they_conceded_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Lemons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => 'Greens', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['lemon_goals' => 0, 'salmon_goals' => 2]),
            2 => $this->scoredMatch(['green_goals' => 1, 'salmon_goals' => 1]),
        ];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_both_teams_in_a_nil_nil_draw_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => 'Lemons', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 0, 'bleu_goals' => 0]),
            2 => $this->scoredMatch(['salmon_goals' => 0, 'lemon_goals' => 0]),
        ];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(2, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_for_a_team_without_a_recorded_score_or_an_unknown_team_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Lemons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => null, 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 0]),
            2 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 0]),
        ];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_when_the_opponent_has_no_recorded_score_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 3])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_counts_hattricks_and_braces_per_match_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 3],
            (object) ['match_id' => 2, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 2],
            (object) ['match_id' => 3, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 1],
            (object) ['match_id' => 4, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 3]),
            2 => $this->scoredMatch(['salmon_goals' => 2, 'bleu_goals' => 2]),
            3 => $this->scoredMatch(['salmon_goals' => 1, 'bleu_goals' => 1]),
            4 => $this->scoredMatch(['salmon_goals' => 0, 'bleu_goals' => 1]),
        ];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['hattricks']);
        $this->assertSame(1, $result['braces']);
    }

    public function test_it_counts_four_or_more_goals_in_a_match_as_one_hattrick_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 5]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 5, 'bleu_goals' => 5])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['hattricks']);
        $this->assertSame(0, $result['braces']);
    }

    public function test_it_ignores_goals_scored_by_other_players_when_counting_hattricks_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 1],
            (object) ['match_id' => 1, 'player_id' => 2, 'team' => 'Salmons', 'goals' => 5],
        ]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 6, 'bleu_goals' => 0])];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['hattricks']);
        $this->assertSame(0, $result['braces']);
    }

    public function test_it_counts_matches_where_the_player_was_player_of_the_match_for_special_stats(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 0],
            (object) ['match_id' => 2, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 0],
            (object) ['match_id' => 3, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 1, 'bleu_goals' => 1], 1),
            2 => $this->scoredMatch(['salmon_goals' => 1, 'bleu_goals' => 1], 2),
            3 => $this->scoredMatch(['salmon_goals' => 1, 'bleu_goals' => 1], null),
        ];

        $result = (new PlayerStatsService)->specialStats($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['player_of_match']);
    }

    public function test_it_skips_appearances_whose_match_is_missing_for_special_stats(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 9, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 3]]);

        $result = (new PlayerStatsService)->specialStats($matchPlayers, [], (object) ['id' => 1]);

        $this->assertSame(['clean_sheets' => 0, 'hattricks' => 0, 'braces' => 0, 'player_of_match' => 0], $result);
    }

    public function test_it_combines_aggregate_special_and_missed_match_stats_for_a_season_for_a_player(): void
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

        $stats = (new PlayerStatsService)->forPlayer($player, $season->id);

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

    public function test_it_returns_the_full_set_of_stat_keys_for_a_player(): void
    {
        $player = Player::factory()->create();

        $stats = (new PlayerStatsService)->forPlayer($player);

        $this->assertEqualsCanonicalizing([
            'matches_played', 'team_goals_for', 'team_goals_against', 'player_goals', 'player_assists',
            'wins', 'draws', 'losses', 'points', 'played_pct', 'points_per_game', 'team_goal_difference',
            'goals_to_game_pct', 'assists_to_game_pct', 'pct_team_goals', 'pct_team_assists',
            'clean_sheets', 'hattricks', 'braces', 'player_of_match', 'matches_missed',
        ], array_keys($stats));
    }

    public function test_it_returns_zeros_for_a_player_with_no_appearances_for_a_player(): void
    {
        $player = Player::factory()->create();
        FootballMatch::factory()->create();

        $stats = (new PlayerStatsService)->forPlayer($player);

        $this->assertSame(0, $stats['matches_played']);
        $this->assertSame(0, $stats['points']);
        $this->assertSame(0, $stats['matches_missed']);
        $this->assertSame(0, $stats['clean_sheets']);
        $this->assertEquals(0, $stats['played_pct']);
    }

    public function test_it_scopes_every_stat_to_the_given_season_for_a_player(): void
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

        $firstSeasonStats = (new PlayerStatsService)->forPlayer($player, $firstSeason->id);
        $secondSeasonStats = (new PlayerStatsService)->forPlayer($player, $secondSeason->id);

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

    public function test_it_combines_every_season_when_the_season_is_all_for_a_player(): void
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

        $stats = (new PlayerStatsService)->forPlayer($player, null);

        $this->assertSame(2, $stats['matches_played']);
        $this->assertSame(3, $stats['player_goals']);
        $this->assertSame(4, $stats['points']);
        $this->assertSame(2, $stats['matches_missed']);
        $this->assertEquals(66.7, $stats['played_pct']);
    }

    public function test_it_ignores_other_players_appearances_for_a_player(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $teammate = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 1]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($teammate)->create(['team' => 'Les Bleus', 'goals' => 5, 'assists' => 4]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($teammate)->create(['team' => 'Les Bleus']);

        $stats = (new PlayerStatsService)->forPlayer($player, $season->id);

        $this->assertSame(1, $stats['matches_played']);
        $this->assertSame(1, $stats['player_goals']);
        $this->assertSame(0, $stats['player_assists']);
        $this->assertSame(0, $stats['matches_missed']);
        $this->assertSame(0, $stats['hattricks']);
    }

    public function test_it_returns_the_five_radar_keys_for_the_radar_max_stats(): void
    {
        $maxStats = (new PlayerStatsService)->radarMaxStats(null);

        $this->assertSame(
            ['player_goals', 'player_assists', 'matches_played', 'player_of_match', 'points_per_game'],
            array_keys($maxStats),
        );
    }

    public function test_it_falls_back_to_one_for_every_stat_when_nobody_has_played_for_the_radar_max_stats(): void
    {
        $maxStats = (new PlayerStatsService)->radarMaxStats(null);

        foreach ($maxStats as $value) {
            $this->assertEquals(1, $value);
        }
    }

    public function test_it_returns_the_highest_total_for_each_stat_across_players_for_the_radar_max_stats(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $scorer = Player::factory()->create();
        $creator = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($scorer)->create(['goals' => 3, 'assists' => 1, 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($scorer)->create(['goals' => 2, 'assists' => 0, 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($creator)->create(['goals' => 1, 'assists' => 4, 'player_of_match' => false]);

        $maxStats = (new PlayerStatsService)->radarMaxStats($season->id);

        $this->assertEquals(5, $maxStats['player_goals']);
        $this->assertEquals(4, $maxStats['player_assists']);
        $this->assertEquals(2, $maxStats['matches_played']);
        $this->assertEquals(2, $maxStats['player_of_match']);
    }

    public function test_it_only_looks_at_the_given_season_for_the_radar_max_stats(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2, 'assists' => 1]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 7, 'assists' => 6]);

        $firstSeasonMax = (new PlayerStatsService)->radarMaxStats($firstSeason->id);
        $allSeasonsMax = (new PlayerStatsService)->radarMaxStats(null);

        $this->assertEquals(2, $firstSeasonMax['player_goals']);
        $this->assertEquals(1, $firstSeasonMax['player_assists']);
        $this->assertEquals(1, $firstSeasonMax['matches_played']);
        $this->assertEquals(9, $allSeasonsMax['player_goals']);
        $this->assertEquals(7, $allSeasonsMax['player_assists']);
        $this->assertEquals(2, $allSeasonsMax['matches_played']);
    }

    public function test_it_ignores_appearances_where_the_player_did_not_play_for_the_radar_max_stats(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => 1, 'assists' => 1]);
        MatchPlayer::factory()->reserve()->for($otherMatch, 'match')->for($season)->for($player)->create(['goals' => 9, 'assists' => 9, 'player_of_match' => true]);

        $maxStats = (new PlayerStatsService)->radarMaxStats($season->id);

        $this->assertEquals(1, $maxStats['player_goals']);
        $this->assertEquals(1, $maxStats['player_assists']);
        $this->assertEquals(1, $maxStats['matches_played']);
        $this->assertEquals(1, $maxStats['player_of_match']);
    }

    public function test_it_replaces_a_zero_maximum_with_one_to_avoid_dividing_by_zero_for_the_radar_max_stats(): void
    {
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($season)->for($player)->create();

        $maxStats = (new PlayerStatsService)->radarMaxStats($season->id);

        $this->assertEquals(1, $maxStats['player_goals']);
        $this->assertEquals(1, $maxStats['player_assists']);
        $this->assertEquals(1, $maxStats['player_of_match']);
        $this->assertEquals(2, $maxStats['matches_played']);
    }

    public function test_it_returns_the_highest_points_per_game_where_a_win_is_three_and_a_draw_is_one_for_the_radar_max_stats(): void
    {
        $season = Season::factory()->create();
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $draw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $winAndDraw = Player::factory()->create();
        $drawOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($winAndDraw)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($winAndDraw)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($drawOnly)->create(['team' => 'Salmons']);

        $maxStats = (new PlayerStatsService)->radarMaxStats($season->id);

        $this->assertEquals(2.0, $maxStats['points_per_game']);
    }

    public function test_it_averages_points_over_wins_and_losses_for_the_radar_max_stats(): void
    {
        $season = Season::factory()->create();
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $winner = Player::factory()->create();
        $loser = Player::factory()->create();
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($winner)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($loser)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $maxStats = (new PlayerStatsService)->radarMaxStats($season->id);

        $this->assertEquals(3.0, $maxStats['points_per_game']);
    }

    public function test_it_ignores_reserve_appearances_when_working_out_points_per_game_for_the_radar_max_stats(): void
    {
        $season = Season::factory()->create();
        $draw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($win, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        $maxStats = (new PlayerStatsService)->radarMaxStats($season->id);

        $this->assertEquals(1.0, $maxStats['points_per_game']);
    }

    public function test_it_only_uses_the_given_season_for_points_per_game_for_the_radar_max_stats(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $draw = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $win = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($draw, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $firstSeasonMax = (new PlayerStatsService)->radarMaxStats($firstSeason->id);
        $allSeasonsMax = (new PlayerStatsService)->radarMaxStats(null);

        $this->assertEquals(1.0, $firstSeasonMax['points_per_game']);
        $this->assertEquals(2.0, $allSeasonsMax['points_per_game']);
    }
}
