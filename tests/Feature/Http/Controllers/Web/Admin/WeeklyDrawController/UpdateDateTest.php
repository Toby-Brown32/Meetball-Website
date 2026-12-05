<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\WeeklyDrawController;

use App\Actions\Draw\UpdatePlannedGameDateAction;
use App\Models\FootballMatch;
use App\Models\PlannedGame;
use App\Models\Season;
use App\Models\User;
use Carbon\CarbonInterface;
use Tests\TestCase;

class UpdateDateTest extends TestCase
{
    public function test_it_moves_the_open_draw_with_the_update_planned_game_date_action(): void
    {
        $this->actingAsAdministrator();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        UpdatePlannedGameDateAction::shouldRun()
            ->once()
            ->withArgs(fn (PlannedGame $plannedGame, CarbonInterface $gameOn) => $plannedGame->is($game) && $gameOn->toDateString() === '2026-01-21')
            ->andReturn($game);

        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-21'])
            ->assertRedirect(route('admin.weekly_draw'))
            ->assertSessionHas('success', 'Game date changed');
    }

    public function test_it_sends_you_back_with_an_error_when_no_teams_are_drawn(): void
    {
        $this->actingAsAdministrator();

        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-21'])
            ->assertRedirect(route('admin.weekly_draw'))
            ->assertSessionHas('error', 'There are no drawn teams to change the date of.');

        $this->assertSame(0, PlannedGame::count());
    }

    public function test_it_requires_a_valid_date(): void
    {
        $this->actingAsAdministrator();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);

        $this->put(route('admin.weekly_draw.date'), [])->assertSessionHasErrors(['game_on']);
        $this->put(route('admin.weekly_draw.date'), ['game_on' => 'next week'])->assertSessionHasErrors(['game_on']);

        $this->assertSame('2026-01-22', $game->fresh()->game_on->toDateString());
    }

    public function test_it_will_not_move_the_draw_onto_or_before_the_latest_match(): void
    {
        $this->actingAsAdministrator();
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-01-15']);
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        $message = 'Pick a date after the last match that no other draw is already on.';

        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-15'])->assertSessionHasErrors(['game_on' => $message]);
        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-14'])->assertSessionHasErrors(['game_on' => $message]);

        $this->assertSame('2026-01-22', $game->fresh()->game_on->toDateString());
    }

    public function test_it_will_not_move_the_draw_onto_another_draws_date(): void
    {
        $this->actingAsAdministrator();
        PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        $open = PlannedGame::factory()->create(['game_on' => '2026-01-29']);

        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-22'])
            ->assertSessionHasErrors(['game_on' => 'Pick a date after the last match that no other draw is already on.']);

        $this->assertSame('2026-01-29', $open->fresh()->game_on->toDateString());
    }

    public function test_it_is_forbidden_to_guests_and_non_administrators(): void
    {
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);

        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-21'])->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->put(route('admin.weekly_draw.date'), ['game_on' => '2026-01-21'])->assertForbidden();

        $this->assertSame('2026-01-22', $game->fresh()->game_on->toDateString());
    }
}
