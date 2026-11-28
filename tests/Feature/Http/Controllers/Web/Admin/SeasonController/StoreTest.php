<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\SeasonController;

use App\Actions\Season\CreateSeasonAction;
use App\Models\Season;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTest extends TestCase
{
    public function test_it_creates_a_season_and_redirects_back_with_a_success_message(): void
    {
        $this->actingAsAdministrator();

        $this->from(route('admin.new_season'))
            ->post(route('admin.new_season.create'), [
                'name' => '2026 Test Season',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
            ])
            ->assertRedirect(route('admin.new_season'))
            ->assertSessionHas('success', 'Season created successfully');

        $this->assertDatabaseHas('seasons', [
            'name' => '2026 Test Season',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
    }

    public function test_it_requires_a_name_and_both_dates(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.new_season.create'), [])
            ->assertSessionHasErrors(['name', 'start_date', 'end_date']);

        $this->assertDatabaseCount('seasons', 0);
    }

    public function test_it_rejects_invalid_dates(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.new_season.create'), ['name' => 'Bad Dates', 'start_date' => 'not-a-date', 'end_date' => 'also-not'])
            ->assertSessionHasErrors(['start_date', 'end_date']);

        $this->assertDatabaseCount('seasons', 0);
    }

    public function test_it_requires_the_end_date_to_be_after_the_start_date(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.new_season.create'), ['name' => 'Same Day', 'start_date' => '2026-01-01', 'end_date' => '2026-01-01'])
            ->assertSessionHasErrors('end_date');
        $this->post(route('admin.new_season.create'), ['name' => 'Backwards', 'start_date' => '2026-02-01', 'end_date' => '2026-01-01'])
            ->assertSessionHasErrors('end_date');
        $this->post(route('admin.new_season.create'), ['name' => 'One Day', 'start_date' => '2026-01-01', 'end_date' => '2026-01-02'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['One Day'], Season::pluck('name')->all());
    }

    public function test_it_limits_the_name_to_255_characters(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.new_season.create'), ['name' => Str::random(256), 'start_date' => '2026-01-01', 'end_date' => '2026-02-01'])
            ->assertSessionHasErrors('name');
        $this->post(route('admin.new_season.create'), ['name' => Str::random(255), 'start_date' => '2026-01-01', 'end_date' => '2026-02-01'])
            ->assertSessionHasNoErrors();
    }

    public function test_it_keeps_the_entered_values_when_validation_fails(): void
    {
        $this->actingAsAdministrator();

        $this->from(route('admin.new_season'))
            ->post(route('admin.new_season.create'), ['name' => 'Half Done', 'start_date' => '2026-01-01'])
            ->assertRedirect(route('admin.new_season'))
            ->assertSessionHasInput('name', 'Half Done');
    }

    public function test_it_creates_the_season_with_the_create_season_action(): void
    {
        $this->actingAsAdministrator();
        CreateSeasonAction::shouldRun()
            ->once()
            ->withArgs(fn (string $name, string $startDate, string $endDate) => [$name, $startDate, $endDate] === ['Spring', '2026-03-01', '2026-06-01'])
            ->andReturn(Season::factory()->make());

        $this->post(route('admin.new_season.create'), ['name' => 'Spring', 'start_date' => '2026-03-01', 'end_date' => '2026-06-01'])
            ->assertRedirect();
    }
}
