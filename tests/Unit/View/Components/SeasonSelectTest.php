<?php

namespace Tests\Unit\View\Components;

use App\Models\Season;
use App\View\Components\SeasonSelect;
use Tests\TestCase;

class SeasonSelectTest extends TestCase
{
    public function test_it_offers_all_seasons_first_then_each_season_by_id(): void
    {
        $newer = Season::factory()->create(['name' => 'Season 2']);
        $older = Season::factory()->create(['name' => 'Season 1']);

        $component = new SeasonSelect(collect([$newer, $older]), (string) $newer->id);

        $this->assertSame([
            ['value' => 'all', 'label' => 'All Seasons'],
            ['value' => (string) $newer->id, 'label' => 'Season 2'],
            ['value' => (string) $older->id, 'label' => 'Season 1'],
        ], $component->items);
        $this->assertSame((string) $newer->id, $component->selected);
    }

    public function test_it_renders_the_dropdown_for_the_season_id_field(): void
    {
        $season = Season::factory()->create(['name' => 'Season 7']);

        $this->blade('<x-season-select :seasons="$seasons" :selected="$id" />', ['seasons' => collect([$season]), 'id' => $season->id])
            ->assertSee('name="season_id"', false)
            ->assertSeeText('Season 7');
    }
}
