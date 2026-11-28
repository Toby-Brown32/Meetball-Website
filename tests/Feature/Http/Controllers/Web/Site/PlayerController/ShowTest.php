<?php

namespace Tests\Feature\Http\Controllers\Web\Site\PlayerController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class ShowTest extends TestCase
{
    public function test_it_shows_a_players_page_to_a_guest(): void
    {
        $player = Player::factory()->create(['forename' => 'Ada', 'surname' => 'Lovelace']);

        $this->get(route('players.show', $player->id))
            ->assertOk()
            ->assertViewIs('public.players_show')
            ->assertViewHas('player', fn ($shown) => $shown->is($player))
            ->assertViewHas('seasonId', 'all')
            ->assertViewHas('comparePlayer', fn ($value) => $value === null)
            ->assertViewHas('compareStatList', fn ($value) => $value === null)
            ->assertSeeText('Ada Lovelace')
            ->assertSeeText('AL');
    }

    public function test_it_splits_the_stat_list_into_two_halves_with_the_larger_half_first(): void
    {
        $player = Player::factory()->create();

        $this->get(route('players.show', $player))
            ->assertViewHas('firstHalf', fn (array $half) => count($half) === 10 && $half[0]['label'] === 'Matches Played' && $half[9]['label'] === 'Team Goals For')
            ->assertViewHas('secondHalf', fn (array $half) => count($half) === 9 && $half[0]['label'] === 'Team Goals Against' && $half[8]['label'] === 'Matches Missed');
    }

    public function test_it_offers_every_other_player_in_the_compare_menu_but_not_the_one_being_shown(): void
    {
        $shown = Player::factory()->create(['forename' => 'Shown', 'surname' => 'Player']);
        $other = Player::factory()->create(['forename' => 'Other', 'surname' => 'Player']);

        $this->get(route('players.show', $shown))
            ->assertViewHas('playerItems', fn ($items) => $items->all() === [['value' => (string) $other->id, 'label' => 'Other Player']]);
    }

    public function test_it_returns_not_found_for_an_unknown_player(): void
    {
        $this->get(route('players.show', 999999))->assertNotFound();
    }

    public function test_it_lists_seasons_newest_first_and_all_players_by_name_for_the_compare_menu(): void
    {
        $older = Season::factory()->create(['start_date' => '2025-01-01']);
        $newer = Season::factory()->create(['start_date' => '2026-01-01']);
        $zoe = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $anna = Player::factory()->create(['forename' => 'Anna', 'surname' => 'Abel']);

        $this->get(route('players.show', $zoe->id))
            ->assertViewHas('seasons', fn ($seasons) => $seasons->pluck('id')->all() === [$newer->id, $older->id])
            ->assertViewHas('allPlayers', fn ($players) => $players->pluck('id')->all() === [$anna->id, $zoe->id]);
    }

    public function test_it_builds_the_stat_list_from_the_players_stats(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null, 'player_of_match_id' => $player->id]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 1, 'assists' => 2]);

        $this->get(route('players.show', $player->id))
            ->assertViewHas('stats', fn ($stats) => $stats['matches_played'] === 1 && $stats['player_goals'] === 1 && $stats['points'] === 3)
            ->assertViewHas('statList', fn ($statList) => array_column($statList, 'label') === [
                'Matches Played', 'Played %', 'Player Goals', 'Player Assists', 'Wins', 'Draws', 'Losses', 'Points',
                'Points per Game', 'Team Goals For', 'Team Goals Against', 'Goal Difference', 'Goals/Game %',
                'Assists/Game %', 'Clean Sheets', 'Player Hattricks', 'Player Braces', 'PotM', 'Matches Missed',
            ])
            ->assertViewHas('statList', function ($statList) {
                $values = array_column($statList, 'value', 'label');

                return $values['Matches Played'] === 1
                    && $values['Played %'] == '100%'
                    && $values['Player Goals'] === 1
                    && $values['Player Assists'] === 2
                    && $values['Wins'] === 1
                    && $values['Points'] === 3
                    && $values['Goals/Game %'] == '100%'
                    && $values['Assists/Game %'] == '200%'
                    && $values['Clean Sheets'] === 1
                    && $values['PotM'] === 1;
            })
            ->assertSeeText('Matches Played')
            ->assertSeeText('Clean Sheets');
    }

    public function test_it_scopes_stats_to_the_requested_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create(['goals' => 5]);

        $this->get(route('players.show', [$player->id, 'season_id' => $firstSeason->id]))
            ->assertViewHas('seasonId', (string) $firstSeason->id)
            ->assertViewHas('stats', fn ($stats) => $stats['player_goals'] === 2);
        $this->get(route('players.show', [$player->id, 'season_id' => 'all']))
            ->assertViewHas('stats', fn ($stats) => $stats['player_goals'] === 7);
        $this->get(route('players.show', $player->id))
            ->assertViewHas('stats', fn ($stats) => $stats['player_goals'] === 7);
    }

    public function test_it_normalises_radar_stats_against_the_best_player_in_the_season(): void
    {
        $season = Season::factory()->create();
        $draw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $best = Player::factory()->create();
        MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 2, 'assists' => 0]);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($best)->create(['team' => 'Les Bleus', 'goals' => 8, 'assists' => 4, 'player_of_match' => true]);

        $this->get(route('players.show', [$player->id, 'season_id' => $season->id]))
            ->assertViewHas('radarStats', fn ($radar) => array_column($radar, 'label') === ['Goals', 'Assists', 'Points/Match', 'PotM', 'Appearances']
                && array_column($radar, 'value') == [25.0, 0.0, 33.33, 0.0, 100.0]
                && array_column($radar, 'raw') == [2, 0, 1.0, 0, 1]);
    }

    public function test_it_shows_zero_radar_values_for_a_player_with_no_appearances(): void
    {
        $player = Player::factory()->create();

        $this->get(route('players.show', $player->id))
            ->assertViewHas('radarStats', fn ($radar) => count($radar) === 5 && array_column($radar, 'value') == [0, 0, 0, 0, 0]);
    }

    public function test_it_adds_comparison_data_for_a_second_player(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create(['forename' => 'Ada', 'surname' => 'Lovelace']);
        $rival = Player::factory()->create(['forename' => 'Grace', 'surname' => 'Hopper']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 1]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($rival)->create(['team' => 'Les Bleus', 'goals' => 3]);

        $this->get(route('players.show', [$player->id, 'comparePlayer' => $rival->id]))
            ->assertOk()
            ->assertViewHas('comparePlayer', fn ($compared) => $compared->is($rival))
            ->assertViewHas('compareStatList', fn ($list) => array_column($list, 'label') === ['Goals', 'Assists', 'Points/Match', 'PotM', 'Appearances']
                && $list[0]['raw'] === 3
                && $list[0]['value'] == 100.0)
            ->assertViewHas('radarStats', fn ($radar) => $radar[0]['raw'] === 1 && $radar[0]['value'] == 33.33)
            ->assertSeeText('Grace Hopper');
    }

    public function test_it_ignores_a_comparison_player_that_does_not_exist(): void
    {
        $player = Player::factory()->create();

        $this->get(route('players.show', [$player->id, 'comparePlayer' => 999999]))
            ->assertOk()
            ->assertViewHas('comparePlayer', fn ($value) => $value === null)
            ->assertViewHas('compareStatList', fn ($value) => $value === null);
    }

    public function test_it_ignores_an_empty_comparison_player(): void
    {
        $player = Player::factory()->create();

        $this->get(route('players.show', [$player->id, 'comparePlayer' => '']))
            ->assertOk()
            ->assertViewHas('comparePlayer', fn ($value) => $value === null);
    }
}
