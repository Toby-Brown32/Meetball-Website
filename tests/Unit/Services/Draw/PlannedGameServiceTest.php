<?php

namespace Tests\Unit\Services\Draw;

use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Services\Draw\PlannedGameService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PlannedGameServiceTest extends TestCase
{
    public function test_it_finds_the_game_for_a_date_or_nothing(): void
    {
        $game = PlannedGame::factory()->create(['game_on' => '2026-12-03']);
        $service = app(PlannedGameService::class);

        $this->assertTrue($service->forGameOn(CarbonImmutable::parse('2026-12-03'))->is($game));
        $this->assertNull($service->forGameOn(CarbonImmutable::parse('2026-12-10')));
    }

    public function test_it_groups_the_lineup_by_slot_in_saved_order_with_team_levels(): void
    {
        $game = PlannedGame::factory()->create();
        $second = Player::factory()->create(['player_level' => 3]);
        $first = Player::factory()->create(['player_level' => 5]);
        $lemon = Player::factory()->create(['player_level' => 4]);
        $reserve = Player::factory()->create(['player_level' => 2]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($second)->salmons()->create(['position' => 1]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($first)->salmons()->create(['position' => 0]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($lemon)->lemons()->create(['position' => 0]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($reserve)->reserve()->create(['position' => 0]);

        $lineup = app(PlannedGameService::class)->lineup($game);

        $this->assertSame([$first->id, $second->id], $lineup['A']['players']->pluck('id')->all());
        $this->assertSame(8, $lineup['A']['level']);
        $this->assertSame([$lemon->id], $lineup['B']['players']->pluck('id')->all());
        $this->assertSame(4, $lineup['B']['level']);
        $this->assertSame([$reserve->id], $lineup['reserves']->pluck('id')->all());
    }

    public function test_it_lists_players_who_are_not_in_the_lineup_by_name(): void
    {
        $game = PlannedGame::factory()->create();
        $inLineup = Player::factory()->create(['surname' => 'Aaron']);
        $zed = Player::factory()->create(['forename' => 'Zed', 'surname' => 'Abel']);
        $amy = Player::factory()->create(['forename' => 'Amy', 'surname' => 'Smith']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($inLineup)->salmons()->create();

        $out = app(PlannedGameService::class)->playersOutOfLineup($game);

        $this->assertSame([$zed->id, $amy->id], $out->pluck('id')->all());
    }
}
