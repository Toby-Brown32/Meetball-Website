<?php

namespace Tests\Feature\View\Components;

use App\Models\Player;
use Tests\TestCase;

class DraftBoardTest extends TestCase
{
    public function test_a_draft_player_shows_the_name_level_and_search_text(): void
    {
        $player = Player::factory()->create(['forename' => 'Ann', 'surname' => 'One', 'nickname' => 'Annie', 'player_level' => 6]);

        $this->blade('<x-draft-player :player="$player" />', ['player' => $player])
            ->assertSee('data-player-id="'.$player->id.'"', false)
            ->assertSee('data-level="6"', false)
            ->assertSee('data-search="ann one annie"', false)
            ->assertSeeText('Ann One');
    }

    public function test_a_draft_player_lists_why_they_were_guaranteed(): void
    {
        $player = Player::factory()->create();
        $player->guaranteed_reasons = ['Missed games (3)', 'Player of the Match'];

        $this->blade('<x-draft-player :player="$player" />', ['player' => $player])
            ->assertSeeText('(Missed games (3), Player of the Match)');
    }

    public function test_a_draft_player_without_reasons_shows_no_brackets(): void
    {
        $player = Player::factory()->create(['forename' => 'Plain', 'surname' => 'Player']);

        $this->blade('<x-draft-player :player="$player" />', ['player' => $player])
            ->assertDontSeeText('(');
    }

    public function test_a_draft_column_lists_its_players_in_a_named_zone(): void
    {
        $players = Player::factory()->count(2)->sequence(['forename' => 'Ann', 'surname' => 'One'], ['forename' => 'Bob', 'surname' => 'Two'])->create();

        $this->blade('<x-draft-column zone="lemons" label="Lemons" :players="$players" />', ['players' => $players])
            ->assertSee('data-zone="lemons"', false)
            ->assertSeeTextInOrder(['Lemons', 'Ann One', 'Bob Two'])
            ->assertDontSee('type="search"', false);
    }

    public function test_only_a_searchable_draft_column_has_a_search_box(): void
    {
        $this->blade('<x-draft-column zone="out" label="Out" :players="$players" :searchable="true" />', ['players' => collect()])
            ->assertSee('type="search"', false);
    }

    public function test_each_team_and_the_reserves_get_their_own_colour_that_the_players_inside_inherit(): void
    {
        $colourFor = fn (string $zone): string => html_entity_decode((string) $this->blade('<x-draft-column :zone="$zone" label="L" :players="$players" />', ['zone' => $zone, 'players' => collect()]));

        $this->assertStringContainsString('[&>li]:bg-rose-400', $colourFor('salmons'));
        $this->assertStringContainsString('[&>li]:bg-yellow-300', $colourFor('lemons'));
        $this->assertStringContainsString('[&>li]:bg-sky-400', $colourFor('reserves'));
        $this->assertStringNotContainsString('[&>li]', $colourFor('out'));
    }

    public function test_only_the_out_list_has_a_maximum_height_with_its_own_scrolling(): void
    {
        $html = fn (string $zone): string => html_entity_decode((string) $this->blade('<x-draft-column :zone="$zone" label="L" :players="$players" />', ['zone' => $zone, 'players' => collect()]));

        $this->assertStringContainsString('max-h-96 overflow-y-auto', $html('out'));
        foreach (['salmons', 'lemons', 'reserves'] as $zone) {
            $this->assertStringNotContainsString('max-h-96', $html($zone));
        }
    }

    public function test_a_draft_player_keeps_the_level_for_the_team_totals_but_does_not_show_it(): void
    {
        $player = Player::factory()->create(['forename' => 'Ann', 'surname' => 'One', 'nickname' => null, 'player_level' => 7, 'missed_games' => 3]);

        $this->blade('<x-draft-player :player="$player" />', ['player' => $player])
            ->assertSee('data-level="7"', false)
            ->assertDontSee('title="Level"', false)
            ->assertDontSeeText('7');
    }

    public function test_a_draft_player_shows_how_many_games_they_have_missed(): void
    {
        $streak = Player::factory()->create(['forename' => 'Ann', 'surname' => 'One', 'missed_games' => 3]);
        $none = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Two', 'missed_games' => 0]);

        $this->blade('<x-draft-player :player="$player" />', ['player' => $streak])->assertSeeText('3 missed');
        $this->blade('<x-draft-player :player="$player" />', ['player' => $none])
            ->assertSeeText('0 missed')
            ->assertSee('title="Games missed as a reserve"', false);
    }
}
