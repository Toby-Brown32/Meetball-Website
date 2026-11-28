<?php

namespace Tests\Feature\Http\Controllers\Web\Site\LeaderboardController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class StatTest extends TestCase
{
    public function test_it_shows_every_supported_stat_to_a_guest(): void
    {
        Season::factory()->create();

        foreach (['goals', 'assists', 'goal_involvements', 'team_goals_for', 'matches_played', 'goal_difference', 'player_of_match'] as $stat) {
            $this->get(route('leaderboard.stat', $stat))
                ->assertOk()
                ->assertViewIs('public.leaderboard_stat')
                ->assertViewHas('stat', $stat);
        }
    }

    public function test_it_lists_every_player_not_just_the_top_five(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $players = Player::factory()->count(7)->create();
        foreach ($players as $index => $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => $index + 1]);
        }

        $this->get(route('leaderboard.stat', 'goals'))
            ->assertViewHas('players', fn ($rows) => $rows->pluck('id')->all() === $players->reverse()->pluck('id')->values()->all());
    }

    public function test_it_defaults_to_the_most_recently_started_season(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        $oldMatch = FootballMatch::factory()->for($older)->create();
        $newMatch = FootballMatch::factory()->for($newer)->create();
        $oldScorer = Player::factory()->create();
        $newScorer = Player::factory()->create();
        MatchPlayer::factory()->played()->for($oldMatch, 'match')->for($older)->for($oldScorer)->create(['goals' => 9]);
        MatchPlayer::factory()->played()->for($newMatch, 'match')->for($newer)->for($newScorer)->create(['goals' => 1]);

        $this->get(route('leaderboard.stat', 'goals'))
            ->assertViewHas('season', $newer->id)
            ->assertViewHas('selectedSeason', $newer->id)
            ->assertViewHas('players', fn ($rows) => $rows->pluck('id')->all() === [$newScorer->id]);
    }

    public function test_it_scopes_the_table_to_the_requested_season_or_all_seasons(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        $oldMatch = FootballMatch::factory()->for($older)->create();
        $newMatch = FootballMatch::factory()->for($newer)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($oldMatch, 'match')->for($older)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($newMatch, 'match')->for($newer)->for($player)->create(['goals' => 3]);

        $this->get(route('leaderboard.stat', ['stat' => 'goals', 'season_id' => $older->id]))
            ->assertViewHas('players', fn ($rows) => $rows->first()->goals == 2);
        $this->get(route('leaderboard.stat', ['stat' => 'goals', 'season_id' => 'all']))
            ->assertViewHas('players', fn ($rows) => $rows->first()->goals == 5);
    }

    public function test_it_passes_the_column_definitions_for_the_stat(): void
    {
        Season::factory()->create();

        $this->get(route('leaderboard.stat', 'assists'))
            ->assertViewHas('columns', fn ($columns) => array_column($columns, 'label') === ['#', 'Name', 'Assists']);
        $this->get(route('leaderboard.stat', 'matches_played'))
            ->assertViewHas('columns', fn ($columns) => array_column($columns, 'label') === ['#', 'Name', 'Matches Played', 'Played %']);
    }

    public function test_it_offers_the_stat_and_season_choices(): void
    {
        $season = Season::factory()->create(['name' => 'Spring Season']);

        $this->get(route('leaderboard.stat', 'goals'))
            ->assertViewHas('statOptions', fn ($options) => $options === [
                'goals' => 'Goals',
                'assists' => 'Assists',
                'goal_involvements' => 'Goal Involvements',
                'team_goals_for' => 'Team Goals For',
                'matches_played' => 'Matches Played',
                'goal_difference' => 'Goal Difference',
                'player_of_match' => 'Player of the Match',
            ])
            ->assertViewHas('statItems', fn ($items) => $items->count() === 7
                && $items->first() === [
                    'value' => 'goals',
                    'label' => 'Goals',
                    'action' => route('leaderboard.stat', 'goals').'?season_id='.$season->id,
                ])
            ->assertViewHas('seasonItems', fn ($items) => $items->all() === [
                ['value' => 'all', 'label' => 'All Seasons'],
                ['value' => (string) $season->id, 'label' => 'Spring Season'],
            ]);
    }

    public function test_it_renders_a_table_row_linking_to_each_player(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['forename' => 'Gina', 'surname' => 'Goals']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => 3]);

        $this->get(route('leaderboard.stat', 'goals'))
            ->assertSeeText('Full Table: goals')
            ->assertSeeText('Gina Goals')
            ->assertSee(route('players.show', $player->id), false)
            ->assertSee(route('leaderboard.index', ['season_id' => $season->id]), false);
    }

    public function test_it_renders_an_empty_table_when_there_are_no_seasons_or_appearances(): void
    {
        $this->get(route('leaderboard.stat', 'goals'))
            ->assertOk()
            ->assertViewHas('season', fn ($value) => $value === null)
            ->assertViewHas('players', fn ($rows) => $rows->count() === 0);
    }

    public function test_it_fails_with_a_server_error_for_an_unknown_stat(): void
    {
        Season::factory()->create();

        $this->get(route('leaderboard.stat', 'not_a_stat'))->assertServerError();
    }
}
