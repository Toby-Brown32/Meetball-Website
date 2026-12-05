<?php

namespace Tests\Unit\Actions\Draw;

use App\Actions\Draw\UpdatePlannedGameDateAction;
use App\Models\FootballMatch;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\Season;
use Carbon\CarbonImmutable;
use LogicException;
use Tests\TestCase;

class UpdatePlannedGameDateActionTest extends TestCase
{
    public function test_it_moves_the_game_and_keeps_its_lineup(): void
    {
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        UpdatePlannedGameDateAction::run(plannedGame: $game, gameOn: CarbonImmutable::parse('2026-01-21 18:30'));

        $game->refresh();
        $this->assertSame('2026-01-21', $game->game_on->toDateString());
        $this->assertSame(1, $game->players()->count());
    }

    public function test_it_will_not_move_a_game_already_saved_as_a_match(): void
    {
        $match = FootballMatch::factory()->for(Season::factory()->create())->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22', 'match_id' => $match->id]);

        $this->expectException(LogicException::class);

        try {
            UpdatePlannedGameDateAction::run(plannedGame: $game, gameOn: CarbonImmutable::parse('2026-01-21'));
        } finally {
            $this->assertSame('2026-01-22', $game->fresh()->game_on->toDateString());
        }
    }
}
