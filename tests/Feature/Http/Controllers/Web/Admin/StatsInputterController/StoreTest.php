<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\StatsInputterController;

use App\Actions\Matches\StoreMatchPlayerStatsAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\Stats\MatchPlayerStatsValidationService;
use Tests\TestCase;

class StoreTest extends TestCase
{
    public function test_it_records_a_played_appearance_and_redirects_back_with_a_success_message(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();

        $this->from(route('admin.stats_inputter'))
            ->post(route('admin.stats_inputter.store'), [
                'match_id' => $match->id,
                'players' => [$player->id => ['team' => 'Les Bleus', 'played' => 1, 'goals' => 2, 'assists' => 1]],
                'selected' => [$player->id],
            ])
            ->assertRedirect(route('admin.stats_inputter'))
            ->assertSessionHas('success', 'Match player stats saved successfully');

        $row = MatchPlayer::where('match_id', $match->id)->where('player_id', $player->id)->sole();
        $this->assertSame('Les Bleus', $row->team);
        $this->assertTrue($row->played);
        $this->assertFalse($row->reserve);
        $this->assertSame(2, $row->goals);
        $this->assertSame(1, $row->assists);
        $this->assertFalse($row->player_of_match);
        $this->assertSame($season->id, $row->season_id);
    }

    public function test_it_records_a_reserve_and_adds_one_to_their_missed_games(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create(['missed_games' => 2]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$player->id],
        ])->assertSessionHasNoErrors();

        $row = MatchPlayer::where('player_id', $player->id)->sole();
        $this->assertTrue($row->reserve);
        $this->assertFalse($row->played);
        $this->assertSame(0, $row->goals);
        $this->assertSame(0, $row->assists);
        $this->assertSame(3, $player->fresh()->missed_games);
    }

    public function test_it_leaves_missed_games_alone_for_players_who_played(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create(['missed_games' => 2]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(2, $player->fresh()->missed_games);
    }

    public function test_it_defaults_missing_goals_and_assists_to_zero_and_a_missing_team_to_null(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['reserve' => 1]],
            'selected' => [$player->id],
        ])->assertSessionHasNoErrors();

        $row = MatchPlayer::where('player_id', $player->id)->sole();
        $this->assertNull($row->team);
        $this->assertSame(0, $row->goals);
        $this->assertSame(0, $row->assists);
    }

    public function test_it_saves_the_stats_with_the_store_match_player_stats_action(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();
        StoreMatchPlayerStatsAction::shouldRun()
            ->once()
            ->withArgs(fn (FootballMatch $given, array $players, array $selected) => $given->is($match) && $selected === [$player->id] && $players[$player->id]['team'] === 'Salmons');

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ])->assertSessionHas('success');
    }

    public function test_it_validates_the_submitted_players_with_the_validation_service_and_redirects_back_with_its_errors(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();
        $this->mock(MatchPlayerStatsValidationService::class)
            ->shouldReceive('validate')
            ->once()
            ->withArgs(fn (array $players, array $selected) => $selected === [$player->id] && isset($players[$player->id]))
            ->andReturn([['players.'.$player->id.'.played' => 'Nope.'], false]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ])->assertSessionHasErrors(['players.'.$player->id.'.played' => 'Nope.']);

        $this->assertSame(0, MatchPlayer::count());
    }

    public function test_it_saves_goals_and_assists_and_treats_blank_boxes_as_zero(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $scorer = Player::factory()->create();
        $blank = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $scorer->id => ['team' => 'Salmons', 'played' => 1, 'goals' => '3', 'assists' => '0'],
                $blank->id => ['team' => 'Salmons', 'played' => 1, 'goals' => '', 'assists' => ''],
            ],
            'selected' => [$scorer->id, $blank->id],
        ])->assertSessionHasNoErrors();

        $scorerRow = MatchPlayer::where('player_id', $scorer->id)->sole();
        $blankRow = MatchPlayer::where('player_id', $blank->id)->sole();
        $this->assertSame([3, 0], [$scorerRow->goals, $scorerRow->assists]);
        $this->assertSame([0, 0], [$blankRow->goals, $blankRow->assists]);
    }

    public function test_it_rejects_negative_or_non_numeric_goals_and_assists_and_saves_nothing(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $negativeGoals = Player::factory()->create();
        $textGoals = Player::factory()->create();
        $negativeAssists = Player::factory()->create();
        $decimalAssists = Player::factory()->create();
        $valid = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $negativeGoals->id => ['team' => 'Salmons', 'played' => 1, 'goals' => '-1'],
                $textGoals->id => ['team' => 'Salmons', 'played' => 1, 'goals' => 'abc'],
                $negativeAssists->id => ['team' => 'Salmons', 'played' => 1, 'assists' => '-2'],
                $decimalAssists->id => ['team' => 'Salmons', 'played' => 1, 'assists' => '1.5'],
                $valid->id => ['team' => 'Salmons', 'played' => 1, 'goals' => '2'],
            ],
            'selected' => [$negativeGoals->id, $textGoals->id, $negativeAssists->id, $decimalAssists->id, $valid->id],
        ])->assertSessionHasErrors([
            'players.'.$negativeGoals->id.'.goals',
            'players.'.$textGoals->id.'.goals',
            'players.'.$negativeAssists->id.'.assists',
            'players.'.$decimalAssists->id.'.assists',
        ])->assertSessionDoesntHaveErrors(['players.'.$valid->id.'.goals']);

        $this->assertSame(0, MatchPlayer::count());
    }

    public function test_it_records_the_player_of_the_match_on_both_the_appearance_and_the_match(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['player_of_match_id' => null]);
        $winner = Player::factory()->create();
        $other = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $winner->id => ['team' => 'Les Bleus', 'played' => 1, 'player_of_match' => 1],
                $other->id => ['team' => 'Les Bleus', 'played' => 1],
            ],
            'selected' => [$winner->id, $other->id],
        ]);

        $this->assertTrue(MatchPlayer::where('player_id', $winner->id)->sole()->player_of_match);
        $this->assertFalse(MatchPlayer::where('player_id', $other->id)->sole()->player_of_match);
        $this->assertSame($winner->id, $match->fresh()->player_of_match_id);
    }

    public function test_it_moves_the_player_of_the_match_when_a_different_player_is_ticked(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $oldWinner = Player::factory()->create();
        $newWinner = Player::factory()->create();
        $notResubmitted = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => $notResubmitted->id]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($oldWinner)->create(['team' => 'Salmons', 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($notResubmitted)->create(['team' => 'Salmons', 'player_of_match' => true]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$newWinner->id => ['team' => 'Les Bleus', 'played' => 1, 'player_of_match' => 1]],
            'selected' => [$newWinner->id],
        ]);

        $this->assertSame($newWinner->id, $match->fresh()->player_of_match_id);
        $this->assertSame([$newWinner->id], MatchPlayer::where('match_id', $match->id)->where('player_of_match', true)->pluck('player_id')->all());
    }

    public function test_it_keeps_the_matchs_existing_player_of_the_match_when_nobody_is_ticked(): void
    {
        $this->actingAsAdministrator();
        $winner = Player::factory()->create();
        $other = Player::factory()->create();
        $match = FootballMatch::factory()->create(['player_of_match_id' => $winner->id]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $winner->id => ['team' => 'Les Bleus', 'played' => 1],
                $other->id => ['team' => 'Les Bleus', 'played' => 1],
            ],
            'selected' => [$winner->id, $other->id],
        ]);

        $this->assertSame($winner->id, $match->fresh()->player_of_match_id);
        $this->assertTrue(MatchPlayer::where('player_id', $winner->id)->sole()->player_of_match);
        $this->assertFalse(MatchPlayer::where('player_id', $other->id)->sole()->player_of_match);
    }

    public function test_it_rejects_more_than_one_player_of_the_match(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['player_of_match_id' => null]);
        $first = Player::factory()->create();
        $second = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $first->id => ['team' => 'Les Bleus', 'played' => 1, 'player_of_match' => 1],
                $second->id => ['team' => 'Les Bleus', 'played' => 1, 'player_of_match' => 1],
            ],
            'selected' => [$first->id, $second->id],
        ])->assertSessionHasErrors(['players.'.$second->id.'.player_of_match']);

        $this->assertSame(0, MatchPlayer::count());
        $this->assertNull($match->fresh()->player_of_match_id);
    }

    public function test_it_rejects_a_player_of_the_match_who_did_not_play(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['player_of_match_id' => null]);
        $reserve = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$reserve->id => ['team' => 'Les Bleus', 'reserve' => 1, 'player_of_match' => 1]],
            'selected' => [$reserve->id],
        ])->assertSessionHasErrors(['players.'.$reserve->id.'.player_of_match']);

        $this->assertSame(0, MatchPlayer::count());
        $this->assertNull($match->fresh()->player_of_match_id);
    }

    public function test_it_records_several_players_across_all_four_teams(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $players = Player::factory()->count(4)->create();
        $teams = ['Les Bleus', 'Salmons', 'Lemons', 'Greens'];
        $payload = [];
        foreach ($players as $index => $player) {
            $payload[$player->id] = ['team' => $teams[$index], 'played' => 1, 'goals' => $index];
        }

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => $payload,
            'selected' => $players->pluck('id')->all(),
        ])->assertSessionHasNoErrors();

        foreach ($players as $index => $player) {
            $row = MatchPlayer::where('player_id', $player->id)->sole();
            $this->assertSame($teams[$index], $row->team);
            $this->assertSame($index, $row->goals);
        }
    }

    public function test_it_updates_an_existing_appearance_instead_of_duplicating_it(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 0, 'assists' => 0]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1, 'goals' => 3, 'assists' => 2]],
            'selected' => [$player->id],
        ]);

        $row = MatchPlayer::where('match_id', $match->id)->where('player_id', $player->id)->sole();
        $this->assertSame('Salmons', $row->team);
        $this->assertSame(3, $row->goals);
        $this->assertSame(2, $row->assists);
    }

    public function test_it_only_counts_a_missed_game_once_when_the_same_reserve_is_resubmitted(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create(['missed_games' => 0]);
        $payload = [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$player->id],
        ];

        $this->post(route('admin.stats_inputter.store'), $payload);
        $this->post(route('admin.stats_inputter.store'), $payload);
        $this->post(route('admin.stats_inputter.store'), $payload);

        $this->assertSame(1, $player->fresh()->missed_games);
        $this->assertSame(1, MatchPlayer::where('player_id', $player->id)->count());
    }

    public function test_it_counts_a_missed_game_when_a_player_who_played_is_changed_to_reserve(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 0]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(1, $player->fresh()->missed_games);
    }

    public function test_it_takes_back_the_missed_game_when_a_reserve_is_corrected_to_played(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 3]);
        $otherMatch = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($otherMatch, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(2, $player->fresh()->missed_games);
        $this->assertTrue(MatchPlayer::where('match_id', $match->id)->where('player_id', $player->id)->first()->played);
    }

    public function test_it_takes_back_the_missed_game_only_once_when_the_correction_is_resubmitted(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 3]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);
        $payload = [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ];

        $this->post(route('admin.stats_inputter.store'), $payload);
        $this->post(route('admin.stats_inputter.store'), $payload);

        $this->assertSame(2, $player->fresh()->missed_games);
    }

    public function test_it_never_takes_missed_games_below_zero_when_a_reserve_is_corrected_after_a_reset(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 0]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(0, $player->fresh()->missed_games);
    }

    public function test_it_counts_a_missed_game_for_each_different_match_the_player_was_a_reserve_in(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($season)->create();
        $secondMatch = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 0]);

        foreach ([$firstMatch, $secondMatch] as $match) {
            $this->post(route('admin.stats_inputter.store'), [
                'match_id' => $match->id,
                'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
                'selected' => [$player->id],
            ]);
        }

        $this->assertSame(2, $player->fresh()->missed_games);
    }

    public function test_it_does_not_let_another_players_reserve_row_stop_a_missed_game_being_counted(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $alreadyReserve = Player::factory()->create(['missed_games' => 0]);
        $newReserve = Player::factory()->create(['missed_games' => 0]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($alreadyReserve)->create(['team' => 'Salmons']);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$newReserve->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$newReserve->id],
        ]);

        $this->assertSame(0, $alreadyReserve->fresh()->missed_games);
        $this->assertSame(1, $newReserve->fresh()->missed_games);
    }

    public function test_it_leaves_other_players_in_the_same_match_untouched(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $submitted = Player::factory()->create();
        $existing = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($existing)->create(['team' => 'Lemons', 'goals' => 4]);

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$submitted->id => ['team' => 'Les Bleus', 'played' => 1]],
            'selected' => [$submitted->id],
        ]);

        $this->assertSame(4, MatchPlayer::where('player_id', $existing->id)->sole()->goals);
        $this->assertSame(2, MatchPlayer::where('match_id', $match->id)->count());
    }

    public function test_it_only_saves_players_that_are_ticked(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $ticked = Player::factory()->create();
        $unticked = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $ticked->id => ['team' => 'Les Bleus', 'played' => 1],
                $unticked->id => ['team' => 'Les Bleus', 'played' => 1],
            ],
            'selected' => [$ticked->id],
        ]);

        $this->assertSame([$ticked->id], MatchPlayer::pluck('player_id')->all());
    }

    public function test_it_reports_a_malformed_players_value_as_a_validation_error_instead_of_failing(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), ['match_id' => $match->id, 'players' => 'not-an-array', 'selected' => [$player->id]])
            ->assertSessionHasErrors('players');

        $this->assertSame(0, MatchPlayer::count());
    }

    public function test_it_requires_the_match_the_players_and_the_selection(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.stats_inputter.store'), [])
            ->assertSessionHasErrors(['match_id', 'players', 'selected']);

        $this->assertDatabaseCount('match_player', 0);
    }

    public function test_it_rejects_an_unknown_match_or_player(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();

        $this->post(route('admin.stats_inputter.store'), ['match_id' => 999999, 'players' => [1 => ['reserve' => 1]], 'selected' => [1]])
            ->assertSessionHasErrors('match_id');
        $this->post(route('admin.stats_inputter.store'), ['match_id' => $match->id, 'players' => [999999 => ['reserve' => 1]], 'selected' => [999999]])
            ->assertSessionHasErrors('selected.0');

        $this->assertDatabaseCount('match_player', 0);
    }

    public function test_it_requires_a_team_for_a_player_who_played(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [$player->id => ['played' => 1]],
            'selected' => [$player->id],
        ])->assertSessionHasErrors(['players.'.$player->id.'.team']);

        $this->assertDatabaseCount('match_player', 0);
    }

    public function test_it_requires_each_selected_player_to_be_either_played_or_reserve(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $neither = Player::factory()->create();
        $both = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $neither->id => ['team' => 'Lemons'],
                $both->id => ['team' => 'Greens', 'played' => 1, 'reserve' => 1],
            ],
            'selected' => [$neither->id, $both->id],
        ])->assertSessionHasErrors(['players.'.$neither->id.'.played', 'players.'.$both->id.'.played']);

        $this->assertDatabaseCount('match_player', 0);
    }

    public function test_it_errors_when_a_selected_player_has_no_row_in_the_submitted_players(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [99999 => []],
            'selected' => [$player->id],
        ])->assertSessionHasErrors(['players.'.$player->id.'.played']);

        $this->assertDatabaseCount('match_player', 0);
    }

    public function test_it_saves_nothing_at_all_when_any_one_selected_player_is_invalid(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $valid = Player::factory()->create(['missed_games' => 0]);
        $invalid = Player::factory()->create();

        $this->post(route('admin.stats_inputter.store'), [
            'match_id' => $match->id,
            'players' => [
                $valid->id => ['team' => 'Salmons', 'reserve' => 1],
                $invalid->id => ['team' => 'Salmons'],
            ],
            'selected' => [$valid->id, $invalid->id],
        ])->assertSessionHasErrors(['players.'.$invalid->id.'.played']);

        $this->assertDatabaseCount('match_player', 0);
        $this->assertSame(0, $valid->fresh()->missed_games);
    }

    public function test_it_sends_the_user_back_with_their_input_when_the_stats_are_invalid(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();

        $this->from(route('admin.stats_inputter'))
            ->post(route('admin.stats_inputter.store'), [
                'match_id' => $match->id,
                'players' => [$player->id => ['team' => 'Greens']],
                'selected' => [$player->id],
            ])
            ->assertRedirect(route('admin.stats_inputter'))
            ->assertSessionHasInput('match_id', $match->id)
            ->assertSessionHasErrors(['players.'.$player->id.'.played']);
    }
}
