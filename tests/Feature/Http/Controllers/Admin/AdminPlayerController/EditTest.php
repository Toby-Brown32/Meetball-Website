<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use App\Models\Player;
use Tests\TestCase;

class EditTest extends TestCase
{
    public function test_it_shows_the_edit_form_filled_with_the_players_details(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['forename' => 'Sam', 'surname' => 'Smith', 'nickname' => 'Sammy', 'player_level' => 3, 'missed_games' => 2]);

        $this->get(route('admin.players.edit', $player))
            ->assertOk()
            ->assertViewIs('admin.players.edit')
            ->assertViewHas('player', fn ($shown) => $shown->is($player))
            ->assertSeeText('Edit Player')
            ->assertSee('value="Sam"', false)
            ->assertSee('value="Smith"', false)
            ->assertSee('value="Sammy"', false)
            ->assertSee('value="2"', false)
            ->assertSee(route('admin.players.update', $player), false)
            ->assertSee(route('admin.players.destroy', $player), false);
    }

    public function test_it_returns_not_found_for_an_unknown_player(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.players.edit', 999999))->assertNotFound();
    }
}
