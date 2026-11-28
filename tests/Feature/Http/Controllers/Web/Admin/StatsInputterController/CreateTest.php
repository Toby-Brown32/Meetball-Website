<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\StatsInputterController;

use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class CreateTest extends TestCase
{
    public function test_it_shows_the_stats_input_form(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.stats_inputter'))
            ->assertOk()
            ->assertViewIs('admin.stats_inputter')
            ->assertSeeText('Match Player Stats Input')
            ->assertSee('name="match_id"', false)
            ->assertSee(route('admin.stats_inputter.store'), false);
    }

    public function test_it_lists_matches_newest_first_with_their_season_and_date(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create(['name' => 'Spring Season']);
        $oldest = FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-01']);
        $newest = FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-15']);
        $middle = FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-08']);

        $this->get(route('admin.stats_inputter'))
            ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$newest->id, $middle->id, $oldest->id]
                && $matches->every(fn ($match) => $match->relationLoaded('season')))
            ->assertSeeText('Spring Season | 2026-01-15');
    }

    public function test_it_lists_players_by_forename_then_surname_with_nicknames_in_brackets(): void
    {
        $this->actingAsAdministrator();
        $annZed = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Zed', 'nickname' => null]);
        $annAbel = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Abel', 'nickname' => 'Annie']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Brown', 'nickname' => null]);

        $this->get(route('admin.stats_inputter'))
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$annAbel->id, $annZed->id, $bob->id])
            ->assertSeeText('Ann Abel (Annie)')
            ->assertSeeText('Ann Zed')
            ->assertSee('name="selected[]" value="'.$bob->id.'"', false)
            ->assertSee('name="players['.$bob->id.'][team]"', false)
            ->assertSee('name="players['.$bob->id.'][played]"', false)
            ->assertSee('name="players['.$bob->id.'][reserve]"', false)
            ->assertSee('name="players['.$bob->id.'][goals]"', false)
            ->assertSee('name="players['.$bob->id.'][assists]"', false)
            ->assertSee('name="players['.$bob->id.'][player_of_match]"', false);
    }

    public function test_it_offers_the_four_teams(): void
    {
        $this->actingAsAdministrator();
        Player::factory()->create();

        $this->get(route('admin.stats_inputter'))
            ->assertSee('<option value="Les Bleus"', false)
            ->assertSee('<option value="Salmons"', false)
            ->assertSee('<option value="Lemons"', false)
            ->assertSee('<option value="Greens"', false);
    }

    public function test_it_refills_the_form_with_the_previous_input_after_a_validation_error(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();

        $oldInput = [
            'match_id' => (string) $match->id,
            'selected' => [(string) $player->id],
            'players' => [$player->id => ['team' => 'Greens', 'reserve' => '1']],
        ];

        $this->withSession(['_old_input' => $oldInput])
            ->get(route('admin.stats_inputter'))
            ->assertSee('<option value="'.$match->id.'" selected>', false)
            ->assertSee('value="'.$player->id.'" class="select-player-checkbox" checked', false)
            ->assertSee('<option value="Greens" selected>', false)
            ->assertSee('class="reserve-checkbox" checked', false)
            ->assertDontSee('class="played-checkbox" checked', false);
    }
}
