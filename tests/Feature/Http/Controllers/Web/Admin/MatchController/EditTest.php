<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class EditTest extends TestCase
{
    public function test_it_shows_the_match_with_every_player_ordered_by_surname_then_forename(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create(['name' => 'Autumn League']);
        $match = FootballMatch::factory()->for($season)->create(['match_date' => '2026-03-05']);
        $zoeSmith = Player::factory()->create(['forename' => 'Zoe', 'surname' => 'Smith']);
        $annSmith = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Smith']);
        $bobAbel = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Abel']);

        $this->get(route('admin.matches.edit', $match))
            ->assertOk()
            ->assertViewIs('admin.matches.edit')
            ->assertViewHas('match', fn ($viewMatch) => $viewMatch->is($match))
            ->assertViewHas('players', fn ($players) => $players->pluck('id')->all() === [$bobAbel->id, $annSmith->id, $zoeSmith->id])
            ->assertViewHas('matchPlayers', fn ($matchPlayers) => $matchPlayers->isEmpty())
            ->assertSeeText('Edit Match')
            ->assertSeeText('Autumn League')
            ->assertSeeText('March 05, 2026');
    }

    public function test_it_loads_existing_appearances_keyed_by_player(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $appeared = Player::factory()->create();
        $absent = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($appeared)->create(['team' => 'Salmons', 'goals' => 2, 'assists' => 1]);

        $this->get(route('admin.matches.edit', $match))->assertViewHas('matchPlayers', function ($matchPlayers) use ($appeared, $absent) {
            $row = $matchPlayers->get($appeared->id);

            return $matchPlayers->count() === 1
                && ! $matchPlayers->has($absent->id)
                && $row->team === 'Salmons'
                && $row->goals === 2
                && $row->assists === 1;
        });
    }

    public function test_it_shows_the_current_opponent_and_score(): void
    {
        $this->actingAsAdministrator();
        $lemons = FootballMatch::factory()->create(['salmon_goals' => 3, 'lemon_goals' => 2, 'green_goals' => null, 'bleu_goals' => null]);
        $greens = FootballMatch::factory()->create(['salmon_goals' => 0, 'green_goals' => 5, 'lemon_goals' => null, 'bleu_goals' => null]);
        $bleus = FootballMatch::factory()->create(['salmon_goals' => 1, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);

        $this->get(route('admin.matches.edit', $lemons))->assertViewHas('sheet', fn ($sheet) => $sheet['score'] === ['salmons' => 3, 'opponent' => 'Lemons', 'opponentGoals' => 2]);
        $this->get(route('admin.matches.edit', $greens))->assertViewHas('sheet', fn ($sheet) => $sheet['score'] === ['salmons' => 0, 'opponent' => 'Greens', 'opponentGoals' => 5]);
        $this->get(route('admin.matches.edit', $bleus))->assertViewHas('sheet', fn ($sheet) => $sheet['score'] === ['salmons' => 1, 'opponent' => 'Les Bleus', 'opponentGoals' => 1]);
    }

    public function test_it_returns_not_found_for_an_unknown_match(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.matches.edit', 999999))->assertNotFound();
    }

    public function test_it_defaults_the_opponent_to_lemons_for_a_match_with_lemons_players_and_no_score_yet(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => null, 'bleu_goals' => null, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for(Player::factory()->create())->create(['team' => 'Lemons']);

        $this->get(route('admin.matches.edit', $match))
            ->assertViewHas('currentOpponent', 'Lemons')
            ->assertViewHas('currentOpponentGoals', 0);
    }

    public function test_it_keeps_les_bleus_as_the_default_opponent_for_a_match_with_no_lemons_players_and_no_score(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => null, 'bleu_goals' => null, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for(Player::factory()->create())->create(['team' => 'Salmons']);

        $this->get(route('admin.matches.edit', $match))->assertViewHas('currentOpponent', 'Les Bleus');
    }

    public function test_it_keeps_the_recorded_opponent_even_when_lemons_players_exist(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'bleu_goals' => 3, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for(Player::factory()->create())->create(['team' => 'Lemons']);

        $this->get(route('admin.matches.edit', $match))
            ->assertViewHas('currentOpponent', 'Les Bleus')
            ->assertViewHas('currentOpponentGoals', 3);
    }

    public function test_it_shows_a_success_message_passed_to_it(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();

        $this->withSession(['success' => 'Lineup saved as the match. Enter the score, goals and assists.'])
            ->get(route('admin.matches.edit', $match))
            ->assertSeeText('Lineup saved as the match. Enter the score, goals and assists.');
    }

    public function test_it_gives_the_sheet_one_row_per_player_with_their_status_team_and_stats(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 2, 'lemon_goals' => 1, 'bleu_goals' => null, 'green_goals' => null]);
        $scorer = Player::factory()->create(['forename' => 'Ann', 'surname' => 'Abel']);
        $reserve = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Brown', 'missed_games' => 3]);
        $benched = Player::factory()->create(['forename' => 'Cat', 'surname' => 'Clark']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($scorer)->create(['team' => 'Salmons', 'goals' => 2, 'assists' => 1]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($reserve)->create(['team' => null]);

        $this->get(route('admin.matches.edit', $match))
            ->assertViewHas('sheet', fn ($sheet) => collect($sheet['players'])->map(fn ($row) => [$row['id'], $row['status'], $row['team'], $row['goals'], $row['assists']])->all() === [
                [$scorer->id, 'played', 'Salmons', 2, 1],
                [$reserve->id, 'reserve', null, 0, 0],
                [$benched->id, 'out', null, 0, 0],
            ]);
    }

    public function test_the_sheet_posts_the_fields_the_update_expects(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();

        $this->get(route('admin.matches.edit', $match))
            ->assertSee('action="'.route('admin.matches.update', $match).'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="player_of_match_id"', false)
            ->assertSee('name="score[salmon_goals]"', false)
            ->assertSee('name="score[opponent]"', false)
            ->assertSee('name="score[opponent_goals]"', false)
            ->assertSee('name="selected[]"', false)
            ->assertSee('Save match')
            ->assertSee('action="'.route('admin.matches.destroy', $match).'"', false)
            ->assertSeeText('Delete this match');
    }

    public function test_it_restores_what_was_typed_when_a_save_is_rejected(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['salmon_goals' => 0]);
        $player = Player::factory()->create();

        $this->withSession(['_old_input' => [
            'score' => ['salmon_goals' => '4', 'opponent' => 'Greens', 'opponent_goals' => '2'],
            'selected' => [(string) $player->id],
            'players' => [$player->id => ['team' => 'Salmons', 'played' => '1', 'goals' => '3', 'assists' => '1']],
        ]])
            ->get(route('admin.matches.edit', $match))
            ->assertViewHas('sheet', fn ($sheet) => $sheet['score'] === ['salmons' => 4, 'opponent' => 'Greens', 'opponentGoals' => 2]
                && $sheet['players'][0]['goals'] === 3
                && $sheet['players'][0]['status'] === 'played');
    }

    public function test_it_lists_why_a_save_was_rejected(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();

        $this->from(route('admin.matches.edit', $match))
            ->followingRedirects()
            ->put(route('admin.matches.update', $match), ['score' => ['opponent' => 'Strangers', 'salmon_goals' => -1, 'opponent_goals' => 'abc']])
            ->assertSee("This couldn't be saved", false)
            ->assertSee('score.opponent is invalid.', false);
    }
}
