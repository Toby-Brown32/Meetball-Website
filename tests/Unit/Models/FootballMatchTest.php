<?php

namespace Tests\Unit\Models;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use Tests\TestCase;

class FootballMatchTest extends TestCase
{
    public function test_it_returns_salmons_and_their_opponent_as_the_sides(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 3, 'lemon_goals' => null, 'bleu_goals' => null, 'green_goals' => 5]);

        $this->assertSame([
            ['team' => TeamsEnum::SALMONS, 'goals' => 3],
            ['team' => TeamsEnum::GREENS, 'goals' => 5],
        ], $match->sides());
    }

    public function test_it_returns_two_non_salmon_teams_as_the_sides(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => null, 'lemon_goals' => 10, 'bleu_goals' => 4, 'green_goals' => null]);

        $this->assertSame([
            ['team' => TeamsEnum::LEMONS, 'goals' => 10],
            ['team' => TeamsEnum::LES_BLEUS, 'goals' => 4],
        ], $match->sides());
    }

    public function test_it_ignores_a_zero_salmon_score_when_two_other_teams_have_scores(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 0, 'lemon_goals' => 10, 'bleu_goals' => 4, 'green_goals' => null]);

        $this->assertSame([
            ['team' => TeamsEnum::LEMONS, 'goals' => 10],
            ['team' => TeamsEnum::LES_BLEUS, 'goals' => 4],
        ], $match->sides());
    }

    public function test_it_ignores_spare_zero_scores_on_an_old_match(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 2, 'lemon_goals' => 0, 'bleu_goals' => 3, 'green_goals' => 0]);

        $this->assertSame([
            ['team' => TeamsEnum::SALMONS, 'goals' => 2],
            ['team' => TeamsEnum::LES_BLEUS, 'goals' => 3],
        ], $match->sides());
    }

    public function test_it_copes_with_three_non_salmon_scores_and_no_salmon_score(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => null, 'lemon_goals' => 2, 'bleu_goals' => 1, 'green_goals' => 0]);

        $this->assertSame([
            ['team' => TeamsEnum::LEMONS, 'goals' => 2],
            ['team' => TeamsEnum::LES_BLEUS, 'goals' => 1],
        ], $match->sides());
    }

    public function test_it_falls_back_to_salmons_against_les_bleus_when_only_salmons_have_a_score(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 2, 'lemon_goals' => null, 'bleu_goals' => null, 'green_goals' => null]);

        $this->assertSame([
            ['team' => TeamsEnum::SALMONS, 'goals' => 2],
            ['team' => TeamsEnum::LES_BLEUS, 'goals' => 0],
        ], $match->sides());
    }

    public function test_it_puts_salmons_first_when_only_one_other_team_has_a_score(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => null, 'lemon_goals' => 6, 'bleu_goals' => null, 'green_goals' => null]);

        $this->assertSame([
            ['team' => TeamsEnum::SALMONS, 'goals' => 0],
            ['team' => TeamsEnum::LEMONS, 'goals' => 6],
        ], $match->sides());
    }

    public function test_it_returns_salmons_against_les_bleus_at_nil_nil_when_nothing_is_scored(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => null, 'lemon_goals' => null, 'bleu_goals' => null, 'green_goals' => null]);

        $this->assertSame([
            ['team' => TeamsEnum::SALMONS, 'goals' => 0],
            ['team' => TeamsEnum::LES_BLEUS, 'goals' => 0],
        ], $match->sides());
    }
}
