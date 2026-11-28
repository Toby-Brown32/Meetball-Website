<?php

namespace Tests\Feature\Http\Controllers\Web\Site\LeaderboardController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_shows_the_leaderboard_to_a_guest_with_all_seven_stats_in_order(): void
    {
        Season::factory()->create();

        $this->get(route('leaderboard.index'))
            ->assertOk()
            ->assertViewIs('public.leaderboard')
            ->assertViewHas('stats', fn ($stats) => array_keys($stats) === [
                'goals', 'assists', 'goal_involvements', 'matches_played', 'team_goals_for', 'goal_difference', 'player_of_match',
            ]);
    }

    public function test_it_defaults_to_the_season_that_started_most_recently(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        $oldMatch = FootballMatch::factory()->for($older)->create();
        $newMatch = FootballMatch::factory()->for($newer)->create();
        $oldScorer = Player::factory()->create(['forename' => 'Olive', 'surname' => 'Old']);
        $newScorer = Player::factory()->create(['forename' => 'Nina', 'surname' => 'New']);
        MatchPlayer::factory()->played()->for($oldMatch, 'match')->for($older)->for($oldScorer)->create(['goals' => 9]);
        MatchPlayer::factory()->played()->for($newMatch, 'match')->for($newer)->for($newScorer)->create(['goals' => 1]);

        $this->get(route('leaderboard.index'))
            ->assertViewHas('season', $newer->id)
            ->assertViewHas('selectedSeason', $newer->id)
            ->assertViewHas('stats', fn ($stats) => $stats['goals']->pluck('id')->all() === [$newScorer->id])
            ->assertSeeText('Nina New')
            ->assertDontSeeText('Olive Old');
    }

    public function test_it_scopes_every_stat_to_the_requested_season(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        Season::factory()->create(['start_date' => '2026-01-01']);
        $oldMatch = FootballMatch::factory()->for($older)->create();
        $oldScorer = Player::factory()->create(['forename' => 'Olive', 'surname' => 'Old']);
        MatchPlayer::factory()->played()->for($oldMatch, 'match')->for($older)->for($oldScorer)->create(['goals' => 2, 'assists' => 1]);

        $this->get(route('leaderboard.index', ['season_id' => $older->id]))
            ->assertViewHas('season', (string) $older->id)
            ->assertViewHas('selectedSeason', (string) $older->id)
            ->assertViewHas('stats', fn ($stats) => $stats['goals']->pluck('id')->all() === [$oldScorer->id]
                && $stats['assists']->pluck('id')->all() === [$oldScorer->id])
            ->assertSeeText('Olive Old');
    }

    public function test_it_combines_every_season_when_the_season_is_all(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        $oldMatch = FootballMatch::factory()->for($older)->create();
        $newMatch = FootballMatch::factory()->for($newer)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($oldMatch, 'match')->for($older)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($newMatch, 'match')->for($newer)->for($player)->create(['goals' => 3]);

        $this->get(route('leaderboard.index', ['season_id' => 'all']))
            ->assertViewHas('season', 'all')
            ->assertViewHas('stats', fn ($stats) => $stats['goals']->first()->goals == 5);
    }

    public function test_it_shows_only_the_top_five_players_for_each_stat(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $players = Player::factory()->count(6)->create();
        foreach ($players as $index => $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['goals' => $index + 1, 'assists' => $index + 1]);
        }

        $this->get(route('leaderboard.index'))
            ->assertViewHas('stats', function ($stats) use ($players) {
                foreach ($stats as $rows) {
                    if ($rows->count() !== 5) {
                        return false;
                    }
                }

                return $stats['goals']->pluck('id')->all() === $players->reverse()->take(5)->pluck('id')->values()->all();
            });
    }

    public function test_it_offers_all_seasons_first_then_seasons_newest_first(): void
    {
        $older = Season::factory()->create(['name' => 'Older Season', 'start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['name' => 'Newer Season', 'start_date' => '2026-01-01']);

        $this->get(route('leaderboard.index'))
            ->assertViewHas('seasonItems', fn ($items) => $items->all() === [
                ['value' => 'all', 'label' => 'All Seasons'],
                ['value' => (string) $newer->id, 'label' => 'Newer Season'],
                ['value' => (string) $older->id, 'label' => 'Older Season'],
            ])
            ->assertViewHas('seasons', fn ($seasons) => $seasons->pluck('id')->all() === [$newer->id, $older->id]);
    }

    public function test_it_shows_empty_leaderboards_when_there_are_no_seasons(): void
    {
        $this->get(route('leaderboard.index'))
            ->assertOk()
            ->assertViewHas('season', fn ($value) => $value === null)
            ->assertViewHas('stats', fn ($stats) => collect($stats)->every(fn ($rows) => $rows->count() === 0));
    }

    public function test_it_shows_matches_played_with_a_percentage_and_links_to_each_full_table(): void
    {
        $season = Season::factory()->create();
        $matches = FootballMatch::factory()->for($season)->count(2)->create();
        $player = Player::factory()->create(['forename' => 'Pat', 'surname' => 'Player']);
        MatchPlayer::factory()->played()->for($matches[0], 'match')->for($season)->for($player)->create();

        $this->get(route('leaderboard.index'))
            ->assertSeeText('Pat Player')
            ->assertSeeText('(50%)')
            ->assertSee(route('leaderboard.stat', ['stat' => 'goals', 'season_id' => $season->id]), false)
            ->assertSee(route('leaderboard.stat', ['stat' => 'player_of_match', 'season_id' => $season->id]), false);
    }

    public function test_it_shows_goal_difference_as_goals_for_minus_goals_against(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 5, 'bleu_goals' => 2, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->get(route('leaderboard.index'))
            ->assertViewHas('stats', fn ($stats) => $stats['goal_difference']->first()->goal_difference == 3);
    }
}
