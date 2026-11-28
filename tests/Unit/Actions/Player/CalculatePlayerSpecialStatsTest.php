<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\CalculatePlayerSpecialStats;
use Tests\TestCase;

class CalculatePlayerSpecialStatsTest extends TestCase
{
    private function scoredMatch(array $goals, ?int $playerOfMatchId = null): object
    {
        return (object) array_merge(
            ['bleu_goals' => null, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null],
            $goals,
            ['player_of_match_id' => $playerOfMatchId],
        );
    }

    public function test_it_returns_zero_for_everything_without_appearances(): void
    {
        $result = (new CalculatePlayerSpecialStats)(collect(), [], (object) ['id' => 1]);

        $this->assertSame(['clean_sheets' => 0, 'hattricks' => 0, 'braces' => 0, 'player_of_match' => 0], $result);
    }

    public function test_it_counts_a_clean_sheet_for_salmons_when_les_bleus_score_nothing(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_salmons_against_lemons_when_les_bleus_did_not_play(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 2, 'lemon_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_les_bleus_when_salmons_score_nothing(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Les Bleus', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['bleu_goals' => 2, 'salmon_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_when_the_opponent_scored(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => 'Les Bleus', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 1]),
            2 => $this->scoredMatch(['bleu_goals' => 3, 'salmon_goals' => 2]),
        ];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_salmons_against_greens(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 2, 'green_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_lemons_when_salmons_score_nothing(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Lemons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['lemon_goals' => 2, 'salmon_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_greens_when_salmons_score_nothing(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Greens', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['green_goals' => 1, 'salmon_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_for_lemons_or_greens_when_they_conceded(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Lemons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => 'Greens', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['lemon_goals' => 0, 'salmon_goals' => 2]),
            2 => $this->scoredMatch(['green_goals' => 1, 'salmon_goals' => 1]),
        ];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_counts_a_clean_sheet_for_both_teams_in_a_nil_nil_draw(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => 'Lemons', 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 0, 'bleu_goals' => 0]),
            2 => $this->scoredMatch(['salmon_goals' => 0, 'lemon_goals' => 0]),
        ];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(2, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_for_a_team_without_a_recorded_score_or_an_unknown_team(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'team' => 'Lemons', 'goals' => 0],
            (object) ['match_id' => 2, 'team' => null, 'goals' => 0],
        ]);
        $matches = [
            1 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 0]),
            2 => $this->scoredMatch(['salmon_goals' => 3, 'bleu_goals' => 0]),
        ];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_does_not_count_a_clean_sheet_when_the_opponent_has_no_recorded_score(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'team' => 'Salmons', 'goals' => 0]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 3])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['clean_sheets']);
    }

    public function test_it_counts_hattricks_and_braces_per_match(): void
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

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['hattricks']);
        $this->assertSame(1, $result['braces']);
    }

    public function test_it_counts_four_or_more_goals_in_a_match_as_one_hattrick(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 1, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 5]]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 5, 'bleu_goals' => 5])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['hattricks']);
        $this->assertSame(0, $result['braces']);
    }

    public function test_it_ignores_goals_scored_by_other_players_when_counting_hattricks(): void
    {
        $matchPlayers = collect([
            (object) ['match_id' => 1, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 1],
            (object) ['match_id' => 1, 'player_id' => 2, 'team' => 'Salmons', 'goals' => 5],
        ]);
        $matches = [1 => $this->scoredMatch(['salmon_goals' => 6, 'bleu_goals' => 0])];

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(0, $result['hattricks']);
        $this->assertSame(0, $result['braces']);
    }

    public function test_it_counts_matches_where_the_player_was_player_of_the_match(): void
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

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, $matches, (object) ['id' => 1]);

        $this->assertSame(1, $result['player_of_match']);
    }

    public function test_it_skips_appearances_whose_match_is_missing(): void
    {
        $matchPlayers = collect([(object) ['match_id' => 9, 'player_id' => 1, 'team' => 'Salmons', 'goals' => 3]]);

        $result = (new CalculatePlayerSpecialStats)($matchPlayers, [], (object) ['id' => 1]);

        $this->assertSame(['clean_sheets' => 0, 'hattricks' => 0, 'braces' => 0, 'player_of_match' => 0], $result);
    }
}
