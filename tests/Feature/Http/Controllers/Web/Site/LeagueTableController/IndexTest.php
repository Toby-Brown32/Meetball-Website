<?php

namespace Tests\Feature\Http\Controllers\Web\Site\LeagueTableController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_shows_the_team_table_by_default_to_a_guest(): void
    {
        $season = Season::factory()->create(['name' => 'Spring Season']);
        FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('league.table'))
            ->assertOk()
            ->assertViewIs('public.league_table')
            ->assertViewHas('type', 'teams')
            ->assertViewHas('season', $season->id)
            ->assertViewHas('table', fn ($table) => array_column($table, 'team') === ['Les Bleus', 'Salmons'] && array_column($table, 'points') === [3, 0])
            ->assertViewHas('columns', fn ($columns) => array_column($columns, 'label') === ['Team', 'Played', 'Won', 'Drawn', 'Lost', 'GF', 'GA', 'GD', 'Points'])
            ->assertSeeText('Les Bleus')
            ->assertSeeText('Salmons');
    }

    public function test_it_defaults_to_the_most_recently_started_season(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        FootballMatch::factory()->for($older)->create(['bleu_goals' => 5, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($newer)->create(['bleu_goals' => 0, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('league.table'))
            ->assertViewHas('season', $newer->id)
            ->assertViewHas('table', fn ($table) => array_column($table, 'team') === ['Salmons', 'Les Bleus']);
    }

    public function test_it_scopes_the_team_table_to_the_requested_season_or_all_seasons(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        FootballMatch::factory()->for($older)->create(['bleu_goals' => 5, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->for($newer)->create(['bleu_goals' => 0, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('league.table', ['season_id' => $older->id]))
            ->assertViewHas('table', fn ($table) => array_column($table, 'team') === ['Les Bleus', 'Salmons']);
        $this->get(route('league.table', ['season_id' => 'all']))
            ->assertViewHas('season', 'all')
            ->assertViewHas('table', fn ($table) => $table[0]['played'] === 2);
    }

    public function test_it_lists_seasons_newest_first(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);

        $this->get(route('league.table'))
            ->assertViewHas('seasons', fn ($seasons) => $seasons->pluck('id')->all() === [$newer->id, $older->id]);
    }

    public function test_it_shows_the_player_table_when_the_type_is_players(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $winner = Player::factory()->create(['forename' => 'Winnie', 'surname' => 'Winner']);
        $loser = Player::factory()->create(['forename' => 'Larry', 'surname' => 'Loser']);
        Player::factory()->create(['forename' => 'Benny', 'surname' => 'Bench']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($winner)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($loser)->create(['team' => 'Salmons']);

        $this->get(route('league.table', ['type' => 'players']))
            ->assertOk()
            ->assertViewIs('public.players_league_table')
            ->assertViewHas('season', $season->id)
            ->assertViewHas('table', fn ($table) => array_column($table, 'player_id') === [$winner->id, $loser->id] && array_column($table, 'points') === [3, 0])
            ->assertViewHas('columns', fn ($columns) => array_column($columns, 'label') === ['#', 'Player', 'Played', 'Wins', 'Points'])
            ->assertSeeText('Winnie Winner')
            ->assertSeeText('Larry Loser')
            ->assertDontSeeText('Benny Bench')
            ->assertSee(route('players.show', $winner->id), false);
    }

    public function test_it_scopes_the_player_table_to_the_requested_season(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        $oldMatch = FootballMatch::factory()->for($older)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $oldPlayer = Player::factory()->create();
        MatchPlayer::factory()->played()->for($oldMatch, 'match')->for($older)->for($oldPlayer)->create(['team' => 'Les Bleus']);

        $this->get(route('league.table', ['type' => 'players', 'season_id' => $older->id]))
            ->assertViewHas('table', fn ($table) => array_column($table, 'player_id') === [$oldPlayer->id]);
        $this->get(route('league.table', ['type' => 'players']))
            ->assertViewHas('season', $newer->id)
            ->assertViewHas('table', fn ($table) => $table === []);
        $this->get(route('league.table', ['type' => 'players', 'season_id' => 'all']))
            ->assertViewHas('table', fn ($table) => array_column($table, 'player_id') === [$oldPlayer->id]);
    }

    public function test_it_treats_an_unrecognised_type_as_the_team_table(): void
    {
        Season::factory()->create();

        $this->get(route('league.table', ['type' => 'nonsense']))
            ->assertOk()
            ->assertViewIs('public.league_table')
            ->assertViewHas('type', 'nonsense');
    }

    public function test_it_shows_empty_tables_when_there_are_no_seasons(): void
    {
        $this->get(route('league.table'))
            ->assertOk()
            ->assertViewHas('season', fn ($value) => $value === null)
            ->assertViewHas('table', fn ($table) => $table === []);
        $this->get(route('league.table', ['type' => 'players']))
            ->assertOk()
            ->assertViewHas('table', fn ($table) => $table === []);
    }
}
