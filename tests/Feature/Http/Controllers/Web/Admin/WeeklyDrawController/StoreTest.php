<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\WeeklyDrawController;

use App\Actions\Draw\SavePlannedGameAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\Season;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StoreTest extends TestCase
{
    public function test_it_draws_nothing_when_no_players_are_selected(): void
    {
        $this->actingAsAdministrator();
        Player::factory()->count(4)->create();

        $this->post(route('admin.weekly_draw'))->assertRedirect(route('admin.weekly_draw'));
        $this->post(route('admin.weekly_draw'), ['players' => []])->assertRedirect(route('admin.weekly_draw'));

        $this->assertSame(0, PlannedGame::count());
    }

    public function test_it_keeps_the_saved_teams_when_nobody_is_selected(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($player)->salmons()->create();
        $this->travelTo(Carbon::parse('2026-01-21'));

        $this->post(route('admin.weekly_draw'), ['players' => []]);

        $this->assertSame(1, $game->players()->count());
    }

    public function test_it_saves_the_draw_as_the_draft_for_the_next_game_and_redirects_back(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $selected = Player::factory()->count(4)->create(['player_level' => 5]);
        $notSelected = Player::factory()->create();

        $this->post(route('admin.weekly_draw'), ['players' => $selected->pluck('id')->all()])
            ->assertRedirect(route('admin.weekly_draw'))
            ->assertSessionHas('success', 'Teams drawn and saved');

        $game = PlannedGame::sole();
        $this->assertSame('2026-01-22', $game->game_on->toDateString());
        $this->assertSame(['lemons' => 2, 'salmons' => 2], $game->players()->get()->countBy(fn ($row) => $row->slot->value)->sortKeys()->all());
        $this->assertEqualsCanonicalizing($selected->pluck('id')->all(), $game->players()->pluck('player_id')->all());
        $this->assertNotContains($notSelected->id, $game->players()->pluck('player_id')->all());
    }

    public function test_it_saves_the_draw_with_the_save_planned_game_action(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $selected = Player::factory()->count(4)->create(['player_level' => 5, 'missed_games' => 0]);
        SavePlannedGameAction::shouldRun()
            ->once()
            ->withArgs(fn (CarbonInterface $gameOn, array $salmons, array $lemons, array $reserves, ?array $reasons) => $gameOn->toDateString() === '2026-01-22'
                && count($salmons) === 2
                && count($lemons) === 2
                && $reserves === []
                && is_array($reasons));

        $this->post(route('admin.weekly_draw'), ['players' => $selected->pluck('id')->all()])->assertRedirect(route('admin.weekly_draw'));
    }

    public function test_it_shows_the_drawn_teams_reserves_and_a_copy_paste_output_on_the_page(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $players = Player::factory()->count(4)->sequence(
            ['forename' => 'Ann', 'surname' => 'One'],
            ['forename' => 'Bob', 'surname' => 'Two'],
            ['forename' => 'Cat', 'surname' => 'Three'],
            ['forename' => 'Dan', 'surname' => 'Four'],
        )->create(['player_level' => 5]);

        $response = $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()]);

        $response->assertSeeText('Salmons')
            ->assertSeeText('Lemons')
            ->assertSeeText('Teams drawn and saved')
            ->assertSeeText('Copy/Paste Output')
            ->assertSeeText('Redraw Teams')
            ->assertSeeText('Ann One')
            ->assertSeeText('Dan Four')
            ->assertViewHas('weeklyDrawOutput', fn ($output) => str_starts_with($output, 'Teams for Thursday 22nd January 2026:')
                && str_contains($output, "Salmon's 🍣\n")
                && str_contains($output, "Lemon's 🍋\n")
                && str_contains($output, 'Ann One')
                && str_contains($output, 'Dan Four')
                && str_ends_with($output, '18:30 Littledown pitch 5.'));
    }

    public function test_it_splits_the_selected_players_into_two_teams(): void
    {
        $this->actingAsAdministrator();
        $selected = Player::factory()->count(4)->create(['player_level' => 5]);
        $notSelected = Player::factory()->create();

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $selected->pluck('id')->all()])
            ->assertViewHas('selected', fn ($ids) => count($ids) === 4)
            ->assertViewHas('teams', function ($teams) use ($selected, $notSelected) {
                $drawnIds = $teams['A']['players']->pluck('id')->merge($teams['B']['players']->pluck('id'))->sort()->values()->all();

                return array_keys($teams) === ['A', 'B', 'reserves', 'guaranteed']
                    && $teams['A']['players']->count() === 2
                    && $teams['B']['players']->count() === 2
                    && $drawnIds === $selected->pluck('id')->sort()->values()->all()
                    && ! in_array($notSelected->id, $drawnIds, true)
                    && $teams['reserves']->count() === 0;
            })
            ->assertViewHas('outPlayers', fn ($out) => $out->pluck('id')->all() === [$notSelected->id]);
    }

    public function test_it_dates_the_output_a_week_after_the_latest_match(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(2)->create();
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-02-05']);

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()])
            ->assertViewHas('weeklyDrawOutput', fn ($output) => str_starts_with($output, 'Teams for Thursday 12th February 2026:'));
        $this->assertSame('2026-02-12', PlannedGame::sole()->game_on->toDateString());
    }

    public function test_it_saves_the_first_draw_on_the_date_picked(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $players = Player::factory()->count(2)->create();
        SavePlannedGameAction::shouldRun()
            ->once()
            ->withArgs(fn (CarbonInterface $gameOn) => $gameOn->toDateString() === '2026-01-21');

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all(), 'game_on' => '2026-01-21'])
            ->assertRedirect(route('admin.weekly_draw'));
    }

    public function test_a_redraw_keeps_the_open_draws_date(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $players = Player::factory()->count(2)->create();
        PlannedGame::factory()->create(['game_on' => '2026-01-20']);
        SavePlannedGameAction::shouldRun()
            ->once()
            ->withArgs(fn (CarbonInterface $gameOn) => $gameOn->toDateString() === '2026-01-20');

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all(), 'redraw' => 1, 'game_on' => '2026-01-25'])
            ->assertRedirect(route('admin.weekly_draw'));
    }

    public function test_it_rejects_a_picked_date_that_is_not_a_date_or_is_not_after_the_latest_match(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(2)->create();
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-01-15']);
        SavePlannedGameAction::shouldNotRun();

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all(), 'game_on' => 'soon'])
            ->assertSessionHasErrors(['game_on']);
        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all(), 'game_on' => '2026-01-15'])
            ->assertSessionHasErrors(['game_on' => 'Pick a date after the last match that no other draw is already on.']);
    }

    public function test_it_draws_sixteen_and_puts_the_rest_on_the_reserve_list(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(18)->create(['missed_games' => 0, 'player_level' => 5]);
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        }

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()])
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->count() === 8
                && $teams['B']['players']->count() === 8
                && $teams['reserves']->count() === 2
                && $teams['guaranteed']->count() === 0)
            ->assertViewHas('weeklyDrawOutput', fn ($output) => str_contains($output, 'Res1: ') && str_contains($output, 'Res2: ') && ! str_contains($output, 'Res3: '))
            ->assertSeeText('Reserves (Drawn Order)');
    }

    public function test_it_always_draws_a_player_who_missed_games_and_says_why(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        $regulars = Player::factory()->count(16)->create(['missed_games' => 0, 'player_level' => 5]);
        $unlucky = Player::factory()->create(['forename' => 'Unlucky', 'surname' => 'Una', 'missed_games' => 5]);
        foreach ($regulars->push($unlucky) as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        }

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $regulars->pluck('id')->all()])
            ->assertSeeText('Unlucky Una')
            ->assertSeeText('(Missed games (5))')
            ->assertViewHas('teams', fn ($teams) => $teams['guaranteed']->pluck('id')->all() === [$unlucky->id]
                && ! $teams['reserves']->pluck('id')->contains($unlucky->id)
                && $teams['reserves']->count() === 1);
        $this->assertSame(['Missed games (5)'], PlannedGamePlayer::where('player_id', $unlucky->id)->sole()->reasons);
    }

    public function test_it_marks_a_guaranteed_player_who_missed_the_cap_as_a_reserve_overflow(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        $players = Player::factory()->count(17)->sequence(fn ($sequence) => ['missed_games' => $sequence->index + 1])->create();
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        }

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()])
            ->assertViewHas('teams', fn ($teams) => $teams['reserves']->count() === 1
                && $teams['reserves']->first()->missed_games === 1
                && $teams['reserves']->first()->is_reserve_overflow === true)
            ->assertSeeText('(Missed games (1))');
    }

    public function test_it_ignores_selected_ids_that_are_not_players(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(2)->create();

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => [$players[0]->id, $players[1]->id, 999999]])
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->count() + $teams['B']['players']->count() === 2);
    }

    public function test_a_second_draw_replaces_the_saved_teams(): void
    {
        $this->actingAsAdministrator();
        $first = Player::factory()->count(4)->create(['player_level' => 5]);
        $second = Player::factory()->count(2)->create(['player_level' => 5]);

        $this->post(route('admin.weekly_draw'), ['players' => $first->pluck('id')->all()]);
        $this->post(route('admin.weekly_draw'), ['players' => $second->pluck('id')->all(), 'redraw' => 1]);

        $this->assertSame(1, PlannedGame::count());
        $this->assertEqualsCanonicalizing($second->pluck('id')->all(), PlannedGamePlayer::pluck('player_id')->all());
    }

    public function test_a_redraw_still_returns_every_selected_player_and_keeps_them_ticked(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(8)->create(['player_level' => 5]);

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all(), 'redraw' => 1])
            ->assertOk()
            ->assertSeeText('Redraw Teams')
            ->assertViewHas('teams', function ($teams) use ($players) {
                $drawnIds = $teams['A']['players']->pluck('id')->merge($teams['B']['players']->pluck('id'))->sort()->values()->all();

                return $drawnIds === $players->pluck('id')->sort()->values()->all();
            })
            ->assertSee('checked', false);
    }

    public function test_a_redraw_works_with_a_single_selected_player(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();

        $this->followingRedirects()->post(route('admin.weekly_draw'), ['players' => [$player->id], 'redraw' => 1])
            ->assertOk()
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->count() + $teams['B']['players']->count() === 1);
    }
}
