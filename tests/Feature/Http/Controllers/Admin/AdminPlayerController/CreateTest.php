<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use Tests\TestCase;

class CreateTest extends TestCase
{
    public function test_it_shows_the_add_player_form(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.players.create'))
            ->assertOk()
            ->assertViewIs('admin.players.create')
            ->assertSeeText('Add New Player')
            ->assertSee('name="forename"', false)
            ->assertSee('name="surname"', false)
            ->assertSee('name="nickname"', false)
            ->assertSee('name="player_level"', false)
            ->assertSee('name="missed_games"', false)
            ->assertSee(route('admin.players.store'), false);
    }

    public function test_it_offers_levels_one_to_eight_with_one_selected_by_default(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.players.create'))
            ->assertSee('<option value="1" selected>1</option>', false)
            ->assertSee('<option value="8" >8</option>', false)
            ->assertDontSee('<option value="9"', false);
    }

    public function test_the_legacy_add_players_route_shows_the_same_form(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.add_players'))
            ->assertOk()
            ->assertViewIs('admin.players.create')
            ->assertSeeText('Add New Player');
    }
}
