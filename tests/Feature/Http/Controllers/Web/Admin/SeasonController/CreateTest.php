<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\SeasonController;

use Tests\TestCase;

class CreateTest extends TestCase
{
    public function test_it_shows_the_new_season_form(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.new_season'))
            ->assertOk()
            ->assertViewIs('admin.new_season')
            ->assertSeeText('Create New Season')
            ->assertSee('name="name"', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false)
            ->assertSee(route('admin.new_season.create'), false);
    }

    public function test_it_shows_the_success_message_after_a_season_is_created(): void
    {
        $this->actingAsAdministrator();

        $this->withSession(['success' => 'Season created successfully'])
            ->get(route('admin.new_season'))
            ->assertSeeText('Season created successfully');
    }
}
