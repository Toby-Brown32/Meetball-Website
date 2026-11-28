<?php

namespace Tests\Unit\Actions\Matches;

use App\Actions\Matches\CreateMatchAction;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class CreateMatchActionTest extends TestCase
{
    public function test_it_saves_the_match_keeping_a_zero_score_distinct_from_no_score(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();

        $match = CreateMatchAction::run(
            seasonId: $season->id,
            matchDate: '2026-01-10',
            salmonGoals: 0,
            bleuGoals: 0,
            lemonGoals: null,
            greenGoals: null,
            playerOfMatchId: $player->id,
        );

        $saved = FootballMatch::sole();
        $this->assertTrue($saved->is($match));
        $this->assertSame($season->id, $saved->season_id);
        $this->assertSame('2026-01-10', substr((string) $saved->match_date, 0, 10));
        $this->assertSame([0, 0, null, null], [$saved->salmon_goals, $saved->bleu_goals, $saved->lemon_goals, $saved->green_goals]);
        $this->assertSame($player->id, $saved->player_of_match_id);
    }

    public function test_it_saves_a_match_without_a_player_of_the_match(): void
    {
        $season = Season::factory()->create();

        CreateMatchAction::run(seasonId: $season->id, matchDate: '2026-01-10', salmonGoals: 2, bleuGoals: 1, lemonGoals: null, greenGoals: null, playerOfMatchId: null);

        $this->assertNull(FootballMatch::sole()->player_of_match_id);
        $this->assertDatabaseCount('match_player', 0);
    }
}
