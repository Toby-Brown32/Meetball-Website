<?php

namespace Tests\Unit\Actions\Draw;

use App\Actions\Draw\SavePlannedGameAction;
use App\Enums\DraftSlotEnum;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class SavePlannedGameActionTest extends TestCase
{
    public function test_it_saves_the_game_with_every_player_in_their_slot_and_position(): void
    {
        [$a, $b, $c, $d, $e] = Player::factory()->count(5)->create()->pluck('id')->all();

        $game = SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a, $b], lemons: [$c], reserves: [$d, $e]);

        $this->assertSame('2026-12-03', $game->game_on->toDateString());
        $rows = PlannedGamePlayer::query()->where('planned_game_id', $game->id)->orderBy('id')->get();
        $this->assertSame(
            [[$a, 'salmons', 0], [$b, 'salmons', 1], [$c, 'lemons', 0], [$d, 'reserve', 0], [$e, 'reserve', 1]],
            $rows->map(fn ($row) => [$row->player_id, $row->slot->value, $row->position])->all(),
        );
    }

    public function test_it_replaces_the_lineup_of_the_same_date_instead_of_adding_another_game(): void
    {
        [$a, $b, $c] = Player::factory()->count(3)->create()->pluck('id')->all();
        $first = SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a], lemons: [$b], reserves: [$c]);

        $second = SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$c], lemons: [], reserves: []);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, PlannedGame::count());
        $this->assertSame([[$c, DraftSlotEnum::SALMONS]], PlannedGamePlayer::all()->map(fn ($row) => [$row->player_id, $row->slot])->all());
    }

    public function test_it_leaves_games_on_other_dates_alone(): void
    {
        $player = Player::factory()->create();
        $other = PlannedGame::factory()->create(['game_on' => '2026-12-10']);
        PlannedGamePlayer::factory()->for($other, 'plannedGame')->for($player)->create();

        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$player->id], lemons: [], reserves: []);

        $this->assertSame(2, PlannedGame::count());
        $this->assertSame(1, $other->players()->count());
    }

    public function test_it_refuses_to_change_a_finalised_game(): void
    {
        $player = Player::factory()->create();
        PlannedGame::factory()->finalised()->create(['game_on' => '2026-12-03']);

        $this->expectException(LogicException::class);

        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$player->id], lemons: [], reserves: []);
    }

    public function test_it_saves_nothing_when_a_player_appears_twice(): void
    {
        $player = Player::factory()->create();

        try {
            SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$player->id], lemons: [$player->id], reserves: []);
            $this->fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, PlannedGame::count());
            $this->assertSame(0, PlannedGamePlayer::count());
        }
    }

    public function test_it_removes_a_player_who_is_no_longer_listed(): void
    {
        [$a, $b] = Player::factory()->count(2)->create()->pluck('id')->all();
        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a, $b], lemons: [], reserves: []);

        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a], lemons: [], reserves: []);

        $this->assertSame([$a], PlannedGamePlayer::pluck('player_id')->all());
    }

    public function test_it_saves_the_reasons_a_player_was_guaranteed(): void
    {
        [$a, $b] = Player::factory()->count(2)->create()->pluck('id')->all();

        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a], lemons: [], reserves: [$b], reasons: [$a => ['Missed games (3)'], $b => []]);

        $this->assertSame(['Missed games (3)'], PlannedGamePlayer::where('player_id', $a)->sole()->reasons);
        $this->assertNull(PlannedGamePlayer::where('player_id', $b)->sole()->reasons);
    }

    public function test_it_keeps_the_saved_reasons_of_players_who_stay_when_none_are_given(): void
    {
        [$a, $b] = Player::factory()->count(2)->create()->pluck('id')->all();
        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a], lemons: [$b], reserves: [], reasons: [$a => ['Missed games (3)']]);

        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$b], lemons: [$a], reserves: []);

        $this->assertSame(['Missed games (3)'], PlannedGamePlayer::where('player_id', $a)->sole()->reasons);
        $this->assertNull(PlannedGamePlayer::where('player_id', $b)->sole()->reasons);
    }

    public function test_it_replaces_the_saved_reasons_when_new_ones_are_given(): void
    {
        [$a] = Player::factory()->count(1)->create()->pluck('id')->all();
        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a], lemons: [], reserves: [], reasons: [$a => ['Missed games (3)']]);

        SavePlannedGameAction::run(gameOn: CarbonImmutable::parse('2026-12-03'), salmons: [$a], lemons: [], reserves: [], reasons: []);

        $this->assertNull(PlannedGamePlayer::sole()->reasons);
    }
}
