<?php

namespace Tests\Unit\Services\Stats;

use App\Services\Stats\MatchPlayerStatsValidationService;
use Tests\TestCase;

class MatchPlayerStatsValidationServiceTest extends TestCase
{
    public function test_it_passes_for_a_player_who_played_with_a_team(): void
    {
        $players = [1 => ['played' => true, 'reserve' => false, 'team' => 'Les Bleus']];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame([], $errors);
        $this->assertTrue($valid);
    }

    public function test_it_passes_for_a_reserve_without_a_team(): void
    {
        $players = [1 => ['played' => false, 'reserve' => true, 'team' => '']];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame([], $errors);
        $this->assertTrue($valid);
    }

    public function test_it_passes_when_nobody_is_selected(): void
    {
        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: [], selected: []);

        $this->assertSame([], $errors);
        $this->assertTrue($valid);
    }

    public function test_it_requires_played_or_reserve(): void
    {
        $players = [1 => ['played' => false, 'reserve' => false, 'team' => 'Les Bleus']];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame(
            ['players.1.played' => 'A player must be marked as either played or reserve.'],
            $errors,
        );
        $this->assertFalse($valid);
    }

    public function test_it_rejects_both_played_and_reserve(): void
    {
        $players = [1 => ['played' => true, 'reserve' => true, 'team' => 'Les Bleus']];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame(
            ['players.1.played' => 'A player cannot be both played and reserve.'],
            $errors,
        );
        $this->assertFalse($valid);
    }

    public function test_it_requires_a_team_when_the_player_played(): void
    {
        $players = [1 => ['played' => true, 'reserve' => false, 'team' => '']];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame(['players.1.team' => 'Team is required for played players.'], $errors);
        $this->assertFalse($valid);
    }

    public function test_it_requires_a_team_when_the_team_key_is_missing(): void
    {
        $players = [1 => ['played' => true]];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertArrayHasKey('players.1.team', $errors);
        $this->assertFalse($valid);
    }

    public function test_it_treats_a_selected_player_with_no_data_as_neither_played_nor_reserve(): void
    {
        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: [], selected: [7]);

        $this->assertArrayHasKey('players.7.played', $errors);
        $this->assertFalse($valid);
    }

    public function test_it_ignores_players_who_are_not_selected(): void
    {
        $players = [
            1 => ['played' => true, 'reserve' => false, 'team' => 'Les Bleus'],
            2 => ['played' => false, 'reserve' => false, 'team' => ''],
        ];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame([], $errors);
        $this->assertTrue($valid);
    }

    public function test_it_reports_a_team_error_alongside_a_played_and_reserve_error(): void
    {
        $players = [1 => ['played' => true, 'reserve' => true, 'team' => '']];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame(['players.1.played', 'players.1.team'], array_keys($errors));
        $this->assertFalse($valid);
    }

    public function test_it_passes_for_a_single_player_of_the_match_who_played(): void
    {
        $players = [
            1 => ['played' => true, 'team' => 'Lemons', 'player_of_match' => true],
            2 => ['played' => true, 'team' => 'Lemons'],
        ];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1, 2]);

        $this->assertSame([], $errors);
        $this->assertTrue($valid);
    }

    public function test_it_rejects_a_second_player_of_the_match(): void
    {
        $players = [
            1 => ['played' => true, 'team' => 'Lemons', 'player_of_match' => true],
            2 => ['played' => true, 'team' => 'Lemons', 'player_of_match' => true],
        ];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1, 2]);

        $this->assertSame(['players.2.player_of_match' => 'Only one player can be player of the match.'], $errors);
        $this->assertFalse($valid);
    }

    public function test_it_rejects_a_player_of_the_match_who_did_not_play(): void
    {
        $players = [1 => ['reserve' => true, 'player_of_match' => true]];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame(['players.1.player_of_match' => 'The player of the match must have played.'], $errors);
        $this->assertFalse($valid);
    }

    public function test_it_ignores_a_player_of_the_match_tick_on_a_player_who_is_not_selected(): void
    {
        $players = [
            1 => ['played' => true, 'team' => 'Lemons'],
            2 => ['reserve' => true, 'player_of_match' => true],
        ];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1]);

        $this->assertSame([], $errors);
        $this->assertTrue($valid);
    }

    public function test_it_reports_errors_for_every_invalid_player(): void
    {
        $players = [
            1 => ['played' => false, 'reserve' => false, 'team' => ''],
            2 => ['played' => true, 'reserve' => true, 'team' => ''],
            3 => ['played' => true, 'reserve' => false, 'team' => ''],
            4 => ['played' => true, 'reserve' => false, 'team' => 'Lemons'],
        ];

        [$errors, $valid] = (new MatchPlayerStatsValidationService)->validate(players: $players, selected: [1, 2, 3, 4]);

        $this->assertSame(
            ['players.1.played', 'players.2.played', 'players.2.team', 'players.3.team'],
            array_keys($errors),
        );
        $this->assertFalse($valid);
    }
}
