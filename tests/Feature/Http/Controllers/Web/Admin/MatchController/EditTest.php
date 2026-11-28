<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class EditTest extends TestCase
{
    public function test_it_shows_the_match_with_every_player_ordered_by_surname_then_forename(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create(['name' => 'Autumn League']);
        $match = FootballMatch::factory()->for($season)->create(['match_date' => '2026-03-05']);
        $zoeSmith = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $annSmith = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Smith']);
        $bobAbel = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Abel']);

        $this->get(route('admin.matches.edit', $match))
            ->assertOk()
            ->assertViewIs('admin.matches.edit')
            ->assertViewHas('match', fn ($viewMatch) => $viewMatch->is($match))
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$bobAbel->id, $annSmith->id, $zoeSmith->id])
            ->assertViewHas('matchPlayers', fn ($matchPlayers) => $matchPlayers->isEmpty())
            ->assertSeeText('Edit Match')
            ->assertSeeText('Autumn League')
            ->assertSeeText('March 05, 2026');
    }

    public function test_it_loads_existing_appearances_keyed_by_player(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        $absent = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['team' => 'Salmons', 'goals' => 2, 'assists' => 1]);

        $this->get(route('admin.matches.edit', $match))->assertViewHas('matchPlayers', function ($matchPlayers) use ($appeared, $absent) {
            $row = $matchPlayers->get($appeared->id);

            return $matchPlayers->count() === 1
                && ! $matchPlayers->has($absent->id)
                && $row->team === 'Salmons'
                && $row->goals === 2
                && $row->assists === 1;
        });
    }

    public function test_it_shows_the_current_opponent_and_score(): void
    {
        $this->actingAsAdministrator();
        $lemons = FootballMatch::factory()->create(['salmon_goals' => 3, 'lemon_goals' => 2, 'green_goals' => null, 'bleu_goals' => null]);
        $greens = FootballMatch::factory()->create(['salmon_goals' => 0, 'green_goals' => 5, 'lemon_goals' => null, 'bleu_goals' => null]);
        $bleus = FootballMatch::factory()->create(['salmon_goals' => 1, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('admin.matches.edit', $lemons))->assertSeeText('Salmons 3')->assertSeeText('Lemons 2');
        $this->get(route('admin.matches.edit', $greens))->assertSeeText('Salmons 0')->assertSeeText('Greens 5');
        $this->get(route('admin.matches.edit', $bleus))->assertSeeText('Salmons 1')->assertSeeText('Les Bleus 1');
    }

    public function test_it_returns_not_found_for_an_unknown_match(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.matches.edit', 999999))->assertNotFound();
    }
}
