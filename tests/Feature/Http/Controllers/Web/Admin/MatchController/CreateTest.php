<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class CreateTest extends TestCase
{
    public function test_it_shows_the_add_match_form_with_every_season_and_player(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create(['name' => 'Spring Season']);
        $player = Player::factory()->create(['forename' => 'Penny', 'surname' => 'Potm']);

        $this->get(route('admin.match_played'))
            ->assertOk()
            ->assertViewIs('admin.match_played')
            ->assertViewHas('seasons', fn ($seasons) => $seasons->pluck('id')->all() === [$season->id])
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$player->id])
            ->assertSeeText('Add New Match')
            ->assertSeeText('Spring Season')
            ->assertSeeText('Penny Potm')
            ->assertSee('name="salmon_goals"', false)
            ->assertSee('name="bleu_goals"', false)
            ->assertSee('name="lemon_goals"', false)
            ->assertSee('name="green_goals"', false)
            ->assertSee(route('admin.match_played.store'), false);
    }

    public function test_it_shows_the_success_message_after_a_match_is_added(): void
    {
        $this->actingAsAdministrator();

        $this->withSession(['success' => 'Match added successfully'])
            ->get(route('admin.match_played'))
            ->assertSeeText('Match added successfully');
    }
}
