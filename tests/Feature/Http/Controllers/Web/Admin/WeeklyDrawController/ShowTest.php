<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\WeeklyDrawController;

use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ShowTest extends TestCase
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
}
