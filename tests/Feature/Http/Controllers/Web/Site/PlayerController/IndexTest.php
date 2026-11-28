<?php

namespace Tests\Feature\Http\Controllers\Web\Site\PlayerController;

use App\Models\Player;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_lists_players_ordered_by_forename_then_surname_for_a_guest(): void
    {
        $zoeSmith = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $annaZed = Player::factory()->create(['forename' => 'Anna', 'surname' => 'Zed']);
        $annaAbel = Player::factory()->create(['forename' => 'Anna', 'surname' => 'Abel']);

        $this->get(route('players.index'))
            ->assertOk()
            ->assertViewIs('public.players_index')
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$annaAbel->id, $annaZed->id, $zoeSmith->id]);
    }

    public function test_it_shows_each_player_with_initials_and_a_link_to_their_page(): void
    {
        $player = Player::factory()->create(['forename' => 'ada', 'surname' => 'lovelace']);

        $this->get(route('players.index'))
            ->assertSeeText('ada lovelace')
            ->assertSeeText('AL')
            ->assertSee(route('players.show', $player->id), false);
    }

    public function test_it_renders_an_empty_page_when_there_are_no_players(): void
    {
        $this->get(route('players.index'))
            ->assertOk()
            ->assertViewHas('players', fn ($players) => $players->count() === 0);
    }
}
