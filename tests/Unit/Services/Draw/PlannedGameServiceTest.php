<?php

namespace Tests\Unit\Services\Draw;

use App\Models\FootballMatch;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\Draw\PlannedGameService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PlannedGameServiceTest extends TestCase
{
    public function test_the_open_game_is_the_latest_one_not_yet_saved_as_a_match(): void
    {
        $service = app(PlannedGameService::class);
        $this->assertNull($service->openGame());

        $match = FootballMatch::factory()->for(Season::factory()->create())->create();
        PlannedGame::factory()->create(['game_on' => '2026-12-17', 'match_id' => $match->id]);
        PlannedGame::factory()->create(['game_on' => '2026-12-03']);
        $latestOpen = PlannedGame::factory()->create(['game_on' => '2026-12-10']);

        $this->assertTrue($service->openGame()->is($latestOpen));
    }

    public function test_a_draw_left_from_before_the_latest_match_is_not_the_open_game(): void
    {
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-12-10']);
        PlannedGame::factory()->create(['game_on' => '2026-12-10']);
        PlannedGame::factory()->create(['game_on' => '2026-12-03']);
        $service = app(PlannedGameService::class);

        $this->assertNull($service->openGame());

        $next = PlannedGame::factory()->create(['game_on' => '2026-12-17']);

        $this->assertTrue($service->openGame()->is($next));
    }

    public function test_a_draw_can_only_go_after_the_latest_match_on_a_date_no_other_draw_uses(): void
    {
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-12-10']);
        $open = PlannedGame::factory()->create(['game_on' => '2026-12-17']);
        PlannedGame::factory()->create(['game_on' => '2026-12-24']);
        $service = app(PlannedGameService::class);

        $this->assertFalse($service->canDrawOn('2026-12-09'));
        $this->assertFalse($service->canDrawOn('2026-12-10'));
        $this->assertTrue($service->canDrawOn('2026-12-11'));
        $this->assertFalse($service->canDrawOn('2026-12-17'));
        $this->assertTrue($service->canDrawOn('2026-12-17', $open));
        $this->assertFalse($service->canDrawOn('2026-12-24', $open));
    }

    public function test_any_date_is_free_before_the_first_match(): void
    {
        $this->assertTrue(app(PlannedGameService::class)->canDrawOn('2020-01-01'));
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

    public function test_it_marks_the_guaranteed_players_and_reserve_overflow_from_the_saved_reasons(): void
    {
        $game = PlannedGame::factory()->create();
        $guaranteed = Player::factory()->create();
        $regular = Player::factory()->create();
        $overflow = Player::factory()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($guaranteed)->salmons()->create(['reasons' => ['Missed games (2)']]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($regular)->lemons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($overflow)->reserve()->create(['reasons' => ['Missed games (1)']]);

        $lineup = app(PlannedGameService::class)->lineup($game);

        $this->assertSame([$guaranteed->id], $lineup['guaranteed']->pluck('id')->all());
        $this->assertSame(['Missed games (2)'], $lineup['A']['players']->first()->guaranteed_reasons);
        $this->assertSame([], $lineup['B']['players']->first()->guaranteed_reasons);
        $this->assertFalse($lineup['B']['players']->first()->guaranteed);
        $this->assertTrue($lineup['reserves']->first()->is_reserve_overflow);
        $this->assertFalse($lineup['A']['players']->first()->is_reserve_overflow);
    }

    public function test_it_lists_the_player_ids_in_the_lineup(): void
    {
        $game = PlannedGame::factory()->create();
        $other = PlannedGame::factory()->create();
        $first = Player::factory()->create();
        $second = Player::factory()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($first)->salmons()->create(['position' => 0]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($second)->reserve()->create(['position' => 0]);
        PlannedGamePlayer::factory()->for($other, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->assertEqualsCanonicalizing([$first->id, $second->id], app(PlannedGameService::class)->playerIds($game));
    }

    public function test_a_game_can_be_finalised_only_when_it_has_team_players_and_is_not_finalised_yet(): void
    {
        $service = app(PlannedGameService::class);
        $withTeam = PlannedGame::factory()->create();
        PlannedGamePlayer::factory()->for($withTeam, 'plannedGame')->for(Player::factory()->create())->lemons()->create();
        $onlyReserves = PlannedGame::factory()->create();
        PlannedGamePlayer::factory()->for($onlyReserves, 'plannedGame')->for(Player::factory()->create())->reserve()->create();
        $empty = PlannedGame::factory()->create();
        $finalised = PlannedGame::factory()->finalised()->create();
        PlannedGamePlayer::factory()->for($finalised, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->assertTrue($service->canFinalise($withTeam));
        $this->assertFalse($service->canFinalise($onlyReserves));
        $this->assertFalse($service->canFinalise($empty));
        $this->assertFalse($service->canFinalise($finalised));
        $this->assertFalse($service->canFinalise(null));
    }

    public function test_it_picks_the_season_the_game_date_falls_in_or_else_the_latest(): void
    {
        $service = app(PlannedGameService::class);
        $older = Season::factory()->create(['start_date' => '2025-01-01', 'end_date' => '2025-12-31']);
        $current = Season::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-06-30']);

        $this->assertTrue($service->seasonFor(CarbonImmutable::parse('2025-06-01'))->is($older));
        $this->assertTrue($service->seasonFor(CarbonImmutable::parse('2026-03-01'))->is($current));
        $this->assertTrue($service->seasonFor(CarbonImmutable::parse('2026-09-01'))->is($current));
    }

    public function test_there_is_no_season_when_none_exist(): void
    {
        $this->assertNull(app(PlannedGameService::class)->seasonFor(CarbonImmutable::parse('2026-03-01')));
    }
}
