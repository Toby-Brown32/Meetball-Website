<?php

namespace Tests\Unit\View\Components;

use App\View\Components\TableTypeSelect;
use Tests\TestCase;

class TableTypeSelectTest extends TestCase
{
    public function test_it_offers_teams_and_players(): void
    {
        $this->assertSame([
            ['value' => 'teams', 'label' => 'Teams'],
            ['value' => 'players', 'label' => 'Players'],
        ], (new TableTypeSelect('players'))->items);
    }

    public function test_it_renders_the_dropdown_for_the_type_field_showing_the_selected_table(): void
    {
        $this->blade('<x-table-type-select selected="players" />')
            ->assertSee('name="type"', false)
            ->assertSeeText('Players');
    }
}
