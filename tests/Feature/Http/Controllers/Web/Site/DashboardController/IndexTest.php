<?php

namespace Tests\Feature\Http\Controllers\Web\Site\DashboardController;

use App\Models\FootballMatch;
use App\Models\Season;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_shows_the_season_covering_today_with_its_matches_and_goals(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15'));
        $old = Season::factory()->create(['name' => 'Old Season', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31']);
        $current = Season::factory()->create(['name' => 'Winter Season', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        FootballMatch::factory()->for($old)->create(['salmon_goals' => 9, 'bleu_goals' => 9, 'lemon_goals' => 9, 'green_goals' => 9]);
        FootballMatch::factory()->for($current)->create(['salmon_goals' => 2, 'bleu_goals' => 1, 'lemon_goals' => 0, 'green_goals' => 0]);
        FootballMatch::factory()->for($current)->create(['salmon_goals' => 0, 'bleu_goals' => 3, 'lemon_goals' => 1, 'green_goals' => 2]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('currentSeason', 'Winter Season')
            ->assertViewHas('matchesPlayed', 2)
            ->assertViewHas('goalsScored', 9)
            ->assertSeeText('Winter Season');
    }

    public function test_it_prefers_the_latest_starting_season_when_several_cover_today(): void
    {
        $this->travelTo(Carbon::parse('2026-02-01'));
        Season::factory()->create(['name' => 'Earlier Start', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        Season::factory()->create(['name' => 'Later Start', 'start_date' => '2026-01-10', 'end_date' => '2026-12-31']);

        $this->get(route('dashboard'))->assertViewHas('currentSeason', 'Later Start');
    }

    public function test_it_includes_a_season_on_its_first_and_last_day(): void
    {
        $this->travelTo(Carbon::parse('2026-03-01'));
        Season::factory()->create(['name' => 'Ends Today', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);

        $this->get(route('dashboard'))->assertViewHas('currentSeason', 'Ends Today');
    }

    public function test_it_falls_back_to_the_most_recently_started_season_when_none_covers_today(): void
    {
        $this->travelTo(Carbon::parse('2027-06-01'));
        $older = Season::factory()->create(['name' => 'Older', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31']);
        $newer = Season::factory()->create(['name' => 'Newer', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        FootballMatch::factory()->for($older)->count(3)->create();
        FootballMatch::factory()->for($newer)->count(1)->create(['salmon_goals' => 4, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('dashboard'))
            ->assertViewHas('currentSeason', 'Newer')
            ->assertViewHas('matchesPlayed', 1)
            ->assertViewHas('goalsScored', 5);
    }

    public function test_it_does_not_treat_a_finished_season_as_current_when_today_falls_between_two_seasons(): void
    {
        $this->travelTo(Carbon::parse('2026-02-01'));
        Season::factory()->create(['name' => 'Finished', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31']);
        Season::factory()->create(['name' => 'Upcoming', 'start_date' => '2026-06-01', 'end_date' => '2026-12-31']);

        $this->get(route('dashboard'))->assertViewHas('currentSeason', 'Upcoming');
    }

    public function test_it_falls_back_to_the_latest_season_when_every_season_is_in_the_future(): void
    {
        $this->travelTo(Carbon::parse('2024-06-01'));
        Season::factory()->create(['name' => 'Soon', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31']);
        Season::factory()->create(['name' => 'Later', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);

        $this->get(route('dashboard'))->assertViewHas('currentSeason', 'Later');
    }

    public function test_it_shows_no_season_and_zeroes_when_there_are_no_seasons(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('currentSeason', 'No season')
            ->assertViewHas('matchesPlayed', 0)
            ->assertViewHas('goalsScored', 0)
            ->assertSeeText('No season');
    }

    public function test_it_shows_zeroes_for_a_season_without_matches(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15'));
        Season::factory()->create(['name' => 'Empty Season', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);

        $this->get(route('dashboard'))
            ->assertViewHas('currentSeason', 'Empty Season')
            ->assertViewHas('matchesPlayed', 0)
            ->assertViewHas('goalsScored', 0);
    }

    public function test_it_counts_unrecorded_scores_as_zero_goals(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15'));
        $season = Season::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('dashboard'))->assertViewHas('goalsScored', 3);
    }

    public function test_it_renders_the_headline_figures_for_a_guest(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15'));
        $season = Season::factory()->create(['name' => 'Winter Season', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        FootballMatch::factory()->for($season)->create(['salmon_goals' => 4, 'bleu_goals' => 3, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Winter Season')
            ->assertSeeText('match played')
            ->assertSeeText('goals scored')
            ->assertSee('<h1', false)
            ->assertSee(route('leaderboard.index'), false);
    }

    public function test_it_keeps_the_about_text_and_contact_buttons(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Meetball is a community for people working in and around the creative agency world')
            ->assertSeeText('If that sounds like your kind of football')
            ->assertSee("'Contact Andy Brown: '", false)
            ->assertSee("'Email: '", false);
    }

    public function test_it_links_the_last_result_from_the_ticker(): void
    {
        $match = FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 4, 'lemon_goals' => 2, 'bleu_goals' => null, 'green_goals' => null]);

        $this->get(route('dashboard'))
            ->assertViewHas('lastResult', fn ($result) => $result->is($match))
            ->assertSeeText('Salmons')
            ->assertSeeText('Lemons')
            ->assertSee(route('matches.show', $match), false);
    }

    public function test_it_shows_a_last_result_between_two_non_salmon_teams(): void
    {
        FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 0, 'lemon_goals' => 10, 'bleu_goals' => 4, 'green_goals' => null]);

        $this->get(route('dashboard'))
            ->assertSeeTextInOrder(['Last result:', 'Lemons', '10 – 4', 'Les Bleus'])
            ->assertDontSeeText('Salmons');
    }

    public function test_it_leaves_the_last_result_out_before_any_match_has_a_score(): void
    {
        $this->get(route('dashboard'))
            ->assertViewHas('lastResult', null)
            ->assertDontSee('/matches/', false);
    }
}
