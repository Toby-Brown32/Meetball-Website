<?php

namespace Tests\Unit\View\Components;

use App\View\Components\EditableDate;
use Carbon\Carbon;
use Tests\TestCase;

class EditableDateTest extends TestCase
{
    public function test_it_defaults_the_field_to_the_given_date(): void
    {
        $component = new EditableDate('game_on', Carbon::parse('2026-12-10 18:30'));

        $this->assertSame('2026-12-10', $component->value);
        $this->assertFalse($component->isChanged);
    }

    public function test_it_keeps_a_date_typed_before_a_rejected_save(): void
    {
        $this->withSession(['_old_input' => ['game_on' => '2026-12-09']])->get('/');

        $component = new EditableDate('game_on', '2026-12-10');

        $this->assertSame('2026-12-09', $component->value);
        $this->assertTrue($component->isChanged);
    }

    public function test_it_shows_the_date_with_a_hidden_field_tied_to_a_form(): void
    {
        $this->blade('<x-editable-date name="match_date" date="2026-12-10" form="match-sheet" />')
            ->assertSeeText('Thursday, December 10, 2026')
            ->assertSeeText('Change')
            ->assertSee('type="date" name="match_date" value="2026-12-10" form="match-sheet"', false);
    }

    public function test_it_leaves_out_the_form_attribute_when_the_field_sits_inside_its_form(): void
    {
        $this->blade('<x-editable-date name="game_on" date="2026-12-10" />')
            ->assertSee('name="game_on" value="2026-12-10" required', false);
    }
}
