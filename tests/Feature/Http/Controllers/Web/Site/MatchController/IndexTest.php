<?php

namespace Tests\Feature\Http\Controllers\Web\Site\MatchController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_shows_the_match_history_page_to_a_guest(): void
    {
        $this->get(route('matches.index'))
            ->assertOk()
            ->assertViewIs('matches.index')
            ->assertSeeText('Match History');
    }

    public function test_it_shows_an_empty_state_when_there_are_no_matches(): void
    {
        $this->get(route('matches.index'))
            ->assertOk()
            ->assertSeeText('No matches found')
            ->assertViewHas('matches', fn ($matches) => $matches->count() === 0);
    }

    public function test_it_orders_matches_by_date_newest_first(): void
    {
        $season = Season::factory()->create();
        $oldest = FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-01']);
        $newest = FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-10']);
        $middle = FootballMatch::factory()->for($season)->create(['match_date' => '2026-01-05']);

        $this->get(route('matches.index'))
            ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$newest->id, $middle->id, $oldest->id]);
    }

    public function test_it_lists_seasons_newest_first_and_defaults_the_selection_to_all(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);

        $this->get(route('matches.index'))
            ->assertViewHas('seasons', fn ($seasons) => $seasons->pluck('id')->all() === [$newer->id, $older->id])
            ->assertViewHas('selectedSeason', 'all');
    }

    public function test_it_filters_matches_by_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        FootballMatch::factory()->for($secondSeason)->create();

        $this->get(route('matches.index', ['season_id' => $firstSeason->id]))
            ->assertViewHas('selectedSeason', (string) $firstSeason->id)
            ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$firstMatch->id]);
    }

    public function test_it_shows_every_season_when_the_season_is_all(): void
    {
        FootballMatch::factory()->for(Season::factory()->create())->create();
        FootballMatch::factory()->for(Season::factory()->create())->create();

        $this->get(route('matches.index', ['season_id' => 'all']))
            ->assertViewHas('selectedSeason', 'all')
            ->assertViewHas('matches', fn ($matches) => $matches->count() === 2);
    }

    public function test_it_paginates_twelve_matches_per_page_and_keeps_the_season_filter_in_the_links(): void
    {
        $season = Season::factory()->create();
        FootballMatch::factory()->for($season)->count(13)->sequence(fn ($sequence) => ['match_date' => now()->subDays($sequence->index)->toDateString()])->create();
        FootballMatch::factory()->for(Season::factory()->create())->create();

        $firstPage = $this->get(route('matches.index', ['season_id' => $season->id]));
        $secondPage = $this->get(route('matches.index', ['season_id' => $season->id, 'page' => 2]));

        $firstPage->assertViewHas('matches', fn ($matches) => $matches->total() === 13 && $matches->perPage() === 12 && $matches->count() === 12);
        $firstPage->assertSee('season_id='.$season->id.'&amp;page=2', false);
        $secondPage->assertViewHas('matches', fn ($matches) => $matches->currentPage() === 2 && $matches->count() === 1);
    }

    public function test_it_loads_each_matchs_players_ordered_by_team_then_played_then_reserve(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $salmon = Player::factory()->create();
        $greenReserve = Player::factory()->create();
        $greenPlayer = Player::factory()->create();
        $lemon = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($greenReserve)->create(['team' => 'Greens']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($greenPlayer)->create(['team' => 'Greens']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);

        $this->get(route('matches.index'))
            ->assertViewHas('matches', fn ($matches) => $matches->first()->players->pluck('id')->all() === [
                $greenPlayer->id, $greenReserve->id, $lemon->id, $salmon->id,
            ]);
    }

    public function test_it_shows_the_score_season_player_count_and_player_of_the_match_on_each_card(): void
    {
        $season = Season::factory()->create(['name' => 'Spring Season']);
        $winner = Player::factory()->create(['forename' => 'Penny', 'surname' => 'Potm']);
        $match = FootballMatch::factory()->for($season)->create([
            'match_date' => '2026-01-10',
            'salmon_goals' => 3,
            'bleu_goals' => 2,
            'lemon_goals' => null,
            'green_goals' => null,
            'player_of_match_id' => $winner->id,
        ]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($winner)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for(Player::factory()->create())->create(['team' => 'Les Bleus']);

        $this->get(route('matches.index'))
            ->assertSeeText('Saturday, Jan 10, 2026')
            ->assertSeeText('Spring Season')
            ->assertSeeText('Salmons')
            ->assertSeeText('Les Bleus')
            ->assertSeeText('Player of the Match')
            ->assertSeeText('Penny Potm')
            ->assertSeeText('2 players')
            ->assertSee(route('matches.show', $match), false);
    }

    public function test_it_names_the_opponent_from_the_recorded_score(): void
    {
        $greensSeason = Season::factory()->create();
        $lemonsSeason = Season::factory()->create();
        $bleusSeason = Season::factory()->create();
        FootballMatch::factory()->for($greensSeason)->create(['salmon_goals' => 1, 'green_goals' => 0, 'lemon_goals' => null, 'bleu_goals' => null]);
        FootballMatch::factory()->for($lemonsSeason)->create(['salmon_goals' => 1, 'lemon_goals' => 0, 'green_goals' => null, 'bleu_goals' => null]);
        FootballMatch::factory()->for($bleusSeason)->create(['salmon_goals' => 1, 'bleu_goals' => 0, 'green_goals' => null, 'lemon_goals' => null]);

        $this->get(route('matches.index', ['season_id' => $greensSeason->id]))
            ->assertSeeText('Greens')->assertDontSeeText('Lemons')->assertDontSeeText('Les Bleus');
        $this->get(route('matches.index', ['season_id' => $lemonsSeason->id]))
            ->assertSeeText('Lemons')->assertDontSeeText('Greens')->assertDontSeeText('Les Bleus');
        $this->get(route('matches.index', ['season_id' => $bleusSeason->id]))
            ->assertSeeText('Les Bleus')->assertDontSeeText('Greens')->assertDontSeeText('Lemons');
    }

    public function test_it_leaves_out_the_player_of_the_match_panel_when_there_is_none(): void
    {
        FootballMatch::factory()->for(Season::factory()->create())->create(['player_of_match_id' => null]);

        $this->get(route('matches.index'))->assertDontSeeText('Player of the Match');
    }
}
