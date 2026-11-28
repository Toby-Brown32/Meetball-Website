<?php

namespace Tests\Feature\Http\Controllers\AdminController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WeeklyDrawTest extends TestCase
{
    public function test_it_shows_the_draw_form_with_every_player_ordered_by_surname_then_forename(): void
    {
        $this->actingAsAdministrator();
        $zoeSmith = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $annSmith = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Smith']);
        $bobAbel = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Abel']);

        $this->get(route('admin.weekly_draw'))
            ->assertOk()
            ->assertViewIs('admin.weekly_draw')
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$bobAbel->id, $annSmith->id, $zoeSmith->id])
            ->assertViewHas('teams', fn ($value) => $value === null)
            ->assertViewHas('weeklyDrawOutput', fn ($value) => $value === null)
            ->assertViewHas('selected', [])
            ->assertSeeText('Weekly Draw')
            ->assertSeeText('Bob Abel')
            ->assertSee('name="players[]"', false)
            ->assertDontSeeText('Redraw Teams');
    }

    public function test_the_next_game_is_a_week_after_the_most_recent_match(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-01']);
        FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-15']);
        FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-08']);

        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('nextGameDate', fn ($date) => $date->toDateString() === '2026-01-22');
    }

    public function test_the_next_game_is_the_coming_thursday_when_there_are_no_matches(): void
    {
        $this->actingAsAdministrator();

        $this->travelTo(Carbon::parse('2026-01-21'));
        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('nextGameDate', fn ($date) => $date->toDateString() === '2026-01-22');

        $this->travelTo(Carbon::parse('2026-01-22'));
        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('nextGameDate', fn ($date) => $date->toDateString() === '2026-01-29');

        $this->travelTo(Carbon::parse('2026-01-23'));
        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('nextGameDate', fn ($date) => $date->toDateString() === '2026-01-29');
    }

    public function test_it_draws_nothing_when_no_players_are_selected(): void
    {
        $this->actingAsAdministrator();
        Player::factory()->count(4)->create();

        $this->post(route('admin.weekly_draw'))
            ->assertOk()
            ->assertViewHas('teams', fn ($value) => $value === null)
            ->assertViewHas('weeklyDrawOutput', fn ($value) => $value === null);
        $this->post(route('admin.weekly_draw'), ['players' => []])
            ->assertViewHas('teams', fn ($value) => $value === null);
    }

    public function test_it_splits_the_selected_players_into_two_teams(): void
    {
        $this->actingAsAdministrator();
        $selected = Player::factory()->count(4)->create(['player_level' => 5]);
        $notSelected = Player::factory()->create();

        $response = $this->post(route('admin.weekly_draw'), ['players' => $selected->pluck('id')->all()]);

        $response->assertOk()
            ->assertViewHas('selected', fn ($ids) => count($ids) === 4)
            ->assertViewHas('teams', function ($teams) use ($selected, $notSelected) {
                $drawnIds = $teams['A']['players']->pluck('id')->merge($teams['B']['players']->pluck('id'))->sort()->values()->all();

                return array_keys($teams) === ['A', 'B', 'reserves', 'guaranteed']
                    && $teams['A']['players']->count() === 2
                    && $teams['B']['players']->count() === 2
                    && $drawnIds === $selected->pluck('id')->sort()->values()->all()
                    && ! in_array($notSelected->id, $drawnIds, true)
                    && $teams['reserves']->count() === 0;
            });
    }

    public function test_it_lists_the_teams_reserves_and_a_copy_paste_output_on_the_page(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $players = Player::factory()->count(4)->sequence(
            ['forename' => 'Ann', 'surname' => 'One'],
            ['forename' => 'Bob', 'surname' => 'Two'],
            ['forename' => 'Cat', 'surname' => 'Three'],
            ['forename' => 'Dan', 'surname' => 'Four'],
        )->create(['player_level' => 5]);

        $response = $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()]);

        $response->assertSeeText('Salmons')
            ->assertSeeText('Lemons')
            ->assertSeeText('Copy/Paste Output')
            ->assertSeeText('Redraw Teams')
            ->assertSeeText('Ann One')
            ->assertSeeText('Dan Four')
            ->assertViewHas('weeklyDrawOutput', fn ($output) => str_starts_with($output, 'Teams for Thursday 22nd January 2026:')
                && str_contains($output, "Salmon's 🍣\n")
                && str_contains($output, "Lemon's 🍋\n")
                && str_contains($output, 'Ann One')
                && str_contains($output, 'Dan Four')
                && str_ends_with($output, '18:30 Littledown pitch 5, £5 subs.'));
    }

    public function test_it_dates_the_output_a_week_after_the_latest_match(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(2)->create();
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-02-05']);

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()])
            ->assertViewHas('weeklyDrawOutput', fn ($output) => str_starts_with($output, 'Teams for Thursday 12th February 2026:'));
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

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()])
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

        $this->post(route('admin.weekly_draw'), ['players' => $regulars->pluck('id')->all()])
            ->assertSeeText('Guaranteed Players')
            ->assertSeeText('Unlucky Una')
            ->assertSeeText('(Missed games (5))')
            ->assertViewHas('teams', fn ($teams) => $teams['guaranteed']->pluck('id')->all() === [$unlucky->id]
                && ! $teams['reserves']->pluck('id')->contains($unlucky->id)
                && $teams['reserves']->count() === 1);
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

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all()])
            ->assertViewHas('teams', fn ($teams) => $teams['reserves']->count() === 1
                && $teams['reserves']->first()->missed_games === 1
                && $teams['reserves']->first()->is_reserve_overflow === true)
            ->assertSeeText('(Missed games (1))');
    }

    public function test_it_ignores_selected_ids_that_are_not_players(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(2)->create();

        $this->post(route('admin.weekly_draw'), ['players' => [$players[0]->id, $players[1]->id, 999999]])
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->count() + $teams['B']['players']->count() === 2);
    }

    public function test_a_redraw_still_returns_every_selected_player_and_keeps_them_ticked(): void
    {
        $this->actingAsAdministrator();
        $players = Player::factory()->count(8)->create(['player_level' => 5]);

        $this->post(route('admin.weekly_draw'), ['players' => $players->pluck('id')->all(), 'redraw' => 1])
            ->assertOk()
            ->assertSeeText('Redraw Teams')
            ->assertViewHas('teams', function ($teams) use ($players) {
                $drawnIds = $teams['A']['players']->pluck('id')->merge($teams['B']['players']->pluck('id'))->sort()->values()->all();

                return $drawnIds === $players->pluck('id')->sort()->values()->all();
            })
            ->assertSee('checked', false);
    }

    public function test_a_redraw_starts_the_selection_from_a_random_position_while_a_normal_draw_keeps_the_order(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        $players = Player::factory()->count(8)->sequence(fn ($sequence) => ['forename' => 'P', 'surname' => 'Player'.$sequence->index])->create(['missed_games' => 2, 'player_level' => 5]);
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        }
        $inputOrder = $players->pluck('id')->all();
        mt_srand(99);
        $offset = rand(0, 7);
        $this->assertGreaterThan(0, $offset);

        $normal = $this->post(route('admin.weekly_draw'), ['players' => $inputOrder]);
        mt_srand(99);
        $redrawn = $this->post(route('admin.weekly_draw'), ['players' => $inputOrder, 'redraw' => 1]);

        $this->assertSame($inputOrder, $normal->viewData('teams')['guaranteed']->pluck('id')->all());
        $this->assertSame(
            array_merge(array_slice($inputOrder, $offset), array_slice($inputOrder, 0, $offset)),
            $redrawn->viewData('teams')['guaranteed']->pluck('id')->all(),
        );
    }

    public function test_a_redraw_works_with_a_single_selected_player(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();

        $this->post(route('admin.weekly_draw'), ['players' => [$player->id], 'redraw' => 1])
            ->assertOk()
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->count() + $teams['B']['players']->count() === 1);
    }
}
