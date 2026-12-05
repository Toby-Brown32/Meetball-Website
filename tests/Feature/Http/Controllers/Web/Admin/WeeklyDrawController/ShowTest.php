<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\WeeklyDrawController;

use App\Models\FootballMatch;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ShowTest extends TestCase
{
    public function test_it_shows_the_draw_form_with_every_player_ordered_by_forename_then_surname(): void
    {
        $this->actingAsAdministrator();
        $zoeAbel = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Abel']);
        $bobSmith = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Smith']);
        $bobAbel = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Abel']);

        $this->get(route('admin.weekly_draw'))
            ->assertOk()
            ->assertViewIs('admin.weekly_draw')
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$bobAbel->id, $bobSmith->id, $zoeAbel->id])
            ->assertSeeInOrder(['Bob Abel', 'Bob Smith', 'Zoe Abel'])
            ->assertSee('columns-2', false)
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
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-22');
    }

    public function test_the_next_game_is_the_coming_thursday_when_there_are_no_matches(): void
    {
        $this->actingAsAdministrator();

        $this->travelTo(Carbon::parse('2026-01-21'));
        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-22');

        $this->travelTo(Carbon::parse('2026-01-22'));
        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-29');

        $this->travelTo(Carbon::parse('2026-01-23'));
        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-29');
    }

    public function test_it_shows_the_saved_teams_with_players_out_of_the_lineup(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $salmon = Player::factory()->create(['forename' => 'Sally', 'surname' => 'Salmon']);
        $lemon = Player::factory()->create(['forename' => 'Leo', 'surname' => 'Lemon']);
        $reserve = Player::factory()->create(['forename' => 'Rita', 'surname' => 'Reserve']);
        $out = Player::factory()->create(['forename' => 'Olly', 'surname' => 'Out']);
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($salmon)->salmons()->create(['reasons' => ['Missed games (3)']]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($lemon)->lemons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($reserve)->reserve()->create();

        $this->get(route('admin.weekly_draw'))
            ->assertOk()
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->pluck('id')->all() === [$salmon->id]
                && $teams['B']['players']->pluck('id')->all() === [$lemon->id]
                && $teams['reserves']->pluck('id')->all() === [$reserve->id]
                && $teams['guaranteed']->pluck('id')->all() === [$salmon->id])
            ->assertViewHas('outPlayers', fn ($players) => $players->pluck('id')->all() === [$out->id])
            ->assertViewHas('selected', fn ($ids) => collect($ids)->sort()->values()->all() === collect([$salmon->id, $lemon->id, $reserve->id])->sort()->values()->all())
            ->assertViewHas('weeklyDrawOutput', fn ($output) => str_contains($output, 'Sally Salmon') && str_contains($output, 'Res1: Rita Reserve'))
            ->assertSeeText('Reserves (Drawn Order)')
            ->assertSeeText('Out of the lineup')
            ->assertSeeText('(Missed games (3))')
            ->assertSeeText('Olly Out')
            ->assertSeeText('Copy')
            ->assertSeeText('Redraw Teams');
    }

    public function test_it_shows_the_open_draw_on_whatever_date_it_was_moved_to(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $player = Player::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-20']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($player)->salmons()->create();

        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('game', fn ($shown) => $shown->is($game))
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-20')
            ->assertViewHas('teams', fn ($teams) => $teams['A']['players']->pluck('id')->all() === [$player->id]);
    }

    public function test_it_ignores_a_draw_that_was_already_saved_as_a_match(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $match = FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-01-15']);
        PlannedGame::factory()->create(['game_on' => '2026-01-15', 'match_id' => $match->id]);

        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('game', null)
            ->assertViewHas('teams', fn ($value) => $value === null)
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-22');
    }

    public function test_it_ignores_a_draw_left_over_from_before_the_latest_match(): void
    {
        $this->actingAsAdministrator();
        FootballMatch::factory()->for(Season::factory()->create())->create(['match_date' => '2026-01-15']);
        $leftOver = PlannedGame::factory()->create(['game_on' => '2026-01-15']);
        PlannedGamePlayer::factory()->for($leftOver, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('game', null)
            ->assertViewHas('teams', fn ($value) => $value === null)
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-22');
    }

    public function test_before_teams_are_drawn_the_date_is_sent_with_the_draw(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));

        $this->get(route('admin.weekly_draw'))
            ->assertSeeText('Thursday, January 22, 2026')
            ->assertSee('id="draw-form"', false)
            ->assertSee('name="game_on" value="2026-01-22" form="draw-form"', false)
            ->assertDontSee('action="'.route('admin.weekly_draw.date').'"', false);
    }

    public function test_once_teams_are_drawn_the_date_saves_on_its_own(): void
    {
        $this->actingAsAdministrator();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->get(route('admin.weekly_draw'))
            ->assertSee('action="'.route('admin.weekly_draw.date').'"', false)
            ->assertSee('name="game_on" value="2026-01-22" required', false)
            ->assertSeeText('Save date');
    }

    public function test_it_offers_to_turn_the_saved_teams_into_the_match_with_the_season_the_game_falls_in(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        Season::factory()->create(['name' => 'Season Old', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31']);
        $current = Season::factory()->create(['name' => 'Season Now', 'start_date' => '2026-01-01', 'end_date' => '2026-06-30']);
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('finaliseSeasonId', $current->id)
            ->assertSeeText('After the game')
            ->assertSeeText('Game played: save lineup and enter stats')
            ->assertSee('name="season_id"', false)
            ->assertSee('<option value="'.$current->id.'" selected>', false);
    }

    public function test_it_does_not_offer_the_match_step_before_there_are_saved_teams(): void
    {
        $this->actingAsAdministrator();
        Season::factory()->create();

        $this->get(route('admin.weekly_draw'))
            ->assertDontSeeText('After the game')
            ->assertDontSee('name="season_id"', false);
    }

    public function test_it_shows_an_error_sent_back_from_the_match_step(): void
    {
        $this->actingAsAdministrator();

        $this->withSession(['error' => 'There is no saved lineup to turn into a match.'])
            ->get(route('admin.weekly_draw'))
            ->assertSeeText('There is no saved lineup to turn into a match.');
    }
}
