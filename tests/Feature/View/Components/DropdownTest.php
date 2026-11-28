<?php

namespace Tests\Feature\View\Components;

use DOMDocument;
use DOMElement;
use Tests\TestCase;

class DropdownTest extends TestCase
{
    public function test_it_keeps_the_selected_value_and_label_inside_the_alpine_attribute_even_when_they_contain_quotes(): void
    {
        $items = [['value' => 'all', 'label' => 'All "Seasons"'], ['value' => '9', 'label' => "O'Neil Cup"]];

        $html = (string) $this->blade('<x-dropdown name="season_id" :items="$items" selected="all" placeholder="All Seasons" />', ['items' => $items]);

        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?><body>'.$html.'</body>');
        $root = $document->getElementsByTagName('div')->item(0);
        $this->assertInstanceOf(DOMElement::class, $root);
        $state = $root->getAttribute('x-data');

        $this->assertStringStartsWith('{ open: false, selected: ', $state);
        $this->assertStringEndsWith(' }', $state);
        $this->assertStringContainsString('All \u0022Seasons\u0022', $state);
        $this->assertSame('', $root->getAttribute('x-init'));
    }

    public function test_it_submits_the_selected_value_in_the_hidden_input_of_the_form(): void
    {
        $items = [['value' => 'players', 'label' => 'Players']];

        $this->blade('<x-dropdown name="type" :items="$items" selected="players" />', ['items' => $items])
            ->assertSee('name="type"', false)
            ->assertSee('selected: ', false)
            ->assertSeeText('Players');
    }

    public function test_it_shows_the_placeholder_when_the_selected_value_is_not_in_the_list(): void
    {
        $this->blade('<x-dropdown name="type" :items="[]" selected="nope" placeholder="Pick one" />')
            ->assertSeeText('Pick one');
    }
}
