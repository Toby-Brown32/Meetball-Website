<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\WeeklyDrawController;

use App\Actions\Draw\SavePlannedGameAction;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UpdateLineupTest extends TestCase
{
    public function test_it_saves_the_new_lineup_for_the_next_game_and_returns_the_updated_message(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        [$ann, $bob, $cat] = Player::factory()->count(3)->sequence(
            ['forename' => 'Ann', 'surname' => 'One'],
            ['forename' => 'Bob', 'surname' => 'Two'],
            ['forename' => 'Cat', 'surname' => 'Three'],
        )->create(['player_level' => 5]);

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [$ann->id], 'lemons' => [$bob->id], 'reserves' => [$cat->id]])
            ->assertOk()
            ->assertJsonPath('output', "Teams for Thursday 22nd January 2026:\n\nSalmon's 🍣\nAnn One\n\nLemon's 🍋\nBob Two\n\nRes1: Cat Three\n\n18:30 Littledown pitch 5.");

        $game = PlannedGame::sole();
        $this->assertSame('2026-01-22', $game->game_on->toDateString());
        $this->assertSame([[$ann->id, 'salmons'], [$bob->id, 'lemons'], [$cat->id, 'reserve']], $game->players()->get()->map(fn ($row) => [$row->player_id, $row->slot->value])->sortBy(fn ($pair) => $pair[0])->values()->all());
    }

    public function test_it_saves_the_lineup_with_the_save_planned_game_action(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        [$ann, $bob] = Player::factory()->count(2)->create();
        SavePlannedGameAction::shouldRun()
            ->once()
            ->withArgs(fn (CarbonInterface $gameOn, array $salmons, array $lemons, array $reserves) => $gameOn->toDateString() === '2026-01-22'
                && $salmons === [$ann->id]
                && $lemons === []
                && $reserves === [$bob->id])
            ->andReturn(PlannedGame::factory()->make(['game_on' => '2026-01-22']));

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [$ann->id], 'lemons' => [], 'reserves' => [$bob->id]])->assertOk();
    }

    public function test_it_keeps_the_reasons_a_player_was_guaranteed_when_they_are_moved(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $player = Player::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($player)->salmons()->create(['reasons' => ['Missed games (3)']]);

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [], 'lemons' => [$player->id], 'reserves' => []])->assertOk();

        $this->assertSame(['Missed games (3)'], PlannedGamePlayer::sole()->reasons);
    }

    public function test_it_saves_the_lineup_on_the_open_draws_date(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $player = Player::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-20']);
        SavePlannedGameAction::shouldRun()
            ->once()
            ->withArgs(fn (CarbonInterface $gameOn, array $salmons) => $gameOn->toDateString() === '2026-01-20' && $salmons === [$player->id])
            ->andReturn($game);

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [$player->id], 'lemons' => [], 'reserves' => []])
            ->assertOk()
            ->assertJsonPath('output', fn ($output) => str_starts_with($output, 'Teams for Tuesday 20th January 2026:'));
    }

    public function test_it_lets_everyone_be_removed_from_the_lineup(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $player = Player::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($player)->salmons()->create();

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [], 'lemons' => [], 'reserves' => []])->assertOk();

        $this->assertSame(0, PlannedGamePlayer::count());
    }

    public function test_it_requires_all_three_lists(): void
    {
        $this->actingAsAdministrator();

        $this->putJson(route('admin.weekly_draw.lineup'), [])->assertJsonValidationErrors(['salmons', 'lemons', 'reserves']);
        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => 'ann', 'lemons' => [], 'reserves' => []])->assertJsonValidationErrors(['salmons']);

        $this->assertSame(0, PlannedGame::count());
    }

    public function test_it_rejects_ids_that_are_not_players(): void
    {
        $this->actingAsAdministrator();

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [999999], 'lemons' => ['x'], 'reserves' => []])
            ->assertJsonValidationErrors(['salmons.0', 'lemons.0']);

        $this->assertSame(0, PlannedGame::count());
    }

    public function test_it_rejects_a_player_who_is_in_two_lists(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();

        $this->putJson(route('admin.weekly_draw.lineup'), ['salmons' => [$player->id], 'lemons' => [$player->id], 'reserves' => []])
            ->assertJsonValidationErrors(['salmons']);

        $this->assertSame(0, PlannedGame::count());
    }

    public function test_it_is_forbidden_to_guests_and_non_administrators(): void
    {
        $payload = ['salmons' => [], 'lemons' => [], 'reserves' => []];

        $this->putJson(route('admin.weekly_draw.lineup'), $payload)->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $this->putJson(route('admin.weekly_draw.lineup'), $payload)->assertForbidden();
        $this->assertSame(0, PlannedGame::count());
    }
}
