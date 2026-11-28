<?php

namespace Tests\Unit\Services\Draw;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\Draw\GuaranteedPlayersService;
use Tests\TestCase;

class GuaranteedPlayersServiceTest extends TestCase
{
    public function test_it_guarantees_andy_brown_when_he_is_selected(): void
    {
        $andy = Player::factory()->create(['id' => 34, 'forename' => 'Andy', 'surname' => 'Brown', 'missed_games' => 0]);
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $others = Player::factory()->count(3)->create(['missed_games' => 0]);
        foreach ($others->push($andy) as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame([34], $result['guaranteed']->pluck('id')->all());
        $this->assertSame(['Andy Brown'], $result['guaranteed']->first()->guaranteed_reasons);
    }

    public function test_it_does_not_guarantee_andy_brown_when_he_is_not_in_the_selection(): void
    {
        Player::factory()->create(['id' => 34, 'missed_games' => 0]);
        $selected = Player::factory()->count(3)->create(['missed_games' => 0]);
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        foreach ($selected as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split($selected);

        $this->assertSame([], $result['guaranteed']->pluck('id')->all());
        $this->assertCount(3, $result['drawn']);
    }

    public function test_it_guarantees_the_player_of_the_match_from_the_most_recent_match_that_had_one(): void
    {
        $season = Season::factory()->create();
        $olderWinner = Player::factory()->create(['missed_games' => 0]);
        $recentWinner = Player::factory()->create(['missed_games' => 0]);
        $other = Player::factory()->create(['missed_games' => 0]);
        FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-01', 'player_of_match_id' => $olderWinner->id]);
        $recent = FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-08', 'player_of_match_id' => $recentWinner->id]);
        FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-15', 'player_of_match_id' => null]);
        foreach ([$olderWinner, $recentWinner, $other] as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $recent->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame([$recentWinner->id], $result['guaranteed']->pluck('id')->all());
        $this->assertSame(['Player of the Match'], $result['guaranteed']->first()->guaranteed_reasons);
    }

    public function test_it_ignores_a_player_of_the_match_who_is_not_in_the_selection(): void
    {
        $season = Season::factory()->create();
        $winner = Player::factory()->create(['missed_games' => 0]);
        $selected = Player::factory()->count(3)->create(['missed_games' => 0]);
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => $winner->id]);
        foreach ($selected as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split($selected);

        $this->assertSame([], $result['guaranteed']->pluck('id')->all());
    }

    public function test_it_guarantees_first_time_players_who_have_no_match_record(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $veterans = Player::factory()->count(5)->create(['missed_games' => 0]);
        $firstTimer = Player::factory()->create(['missed_games' => 0]);
        foreach ($veterans as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame([$firstTimer->id], $result['guaranteed']->pluck('id')->all());
        $this->assertSame(['First timer'], $result['guaranteed']->first()->guaranteed_reasons);
    }

    public function test_it_guarantees_a_player_whose_most_recent_appearance_was_as_a_reserve(): void
    {
        $season = Season::factory()->create();
        $older = FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-01', 'player_of_match_id' => null]);
        $recent = FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-08', 'player_of_match_id' => null]);
        $recentReserve = Player::factory()->create(['missed_games' => 0]);
        $formerReserve = Player::factory()->create(['missed_games' => 0]);
        $regular = Player::factory()->create(['missed_games' => 0]);
        MatchPlayer::factory()->reserve()->create(['match_id' => $recent->id, 'player_id' => $recentReserve->id, 'season_id' => $season->id]);
        MatchPlayer::factory()->reserve()->create(['match_id' => $older->id, 'player_id' => $formerReserve->id, 'season_id' => $season->id]);
        MatchPlayer::factory()->played()->create(['match_id' => $recent->id, 'player_id' => $formerReserve->id, 'season_id' => $season->id]);
        MatchPlayer::factory()->played()->create(['match_id' => $recent->id, 'player_id' => $regular->id, 'season_id' => $season->id]);

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame([$recentReserve->id], $result['guaranteed']->pluck('id')->all());
        $this->assertSame(['Recent reserve'], $result['guaranteed']->first()->guaranteed_reasons);
    }

    public function test_it_guarantees_players_with_missed_games_and_attaches_the_reason(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $missedTwo = Player::factory()->create(['missed_games' => 2]);
        $missedFive = Player::factory()->create(['missed_games' => 5]);
        $others = Player::factory()->count(3)->create(['missed_games' => 0]);
        foreach ($others->push($missedTwo, $missedFive) as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame([$missedFive->id, $missedTwo->id], $result['guaranteed']->pluck('id')->all());
        $this->assertSame(['Missed games (5)'], $result['guaranteed']->first()->guaranteed_reasons);
        $this->assertSame('Missed games (5)', $result['guaranteed']->first()->guaranteed_reason);
        $this->assertSame(['Missed games (2)'], $result['guaranteed']->last()->guaranteed_reasons);
    }

    public function test_it_orders_guaranteed_players_by_priority(): void
    {
        $season = Season::factory()->create();
        $older = FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-01', 'player_of_match_id' => null]);
        $andy = Player::factory()->create(['id' => 34, 'missed_games' => 0]);
        $winner = Player::factory()->create(['missed_games' => 0]);
        $recent = FootballMatch::factory()->create(['season_id' => $season->id, 'match_date' => '2026-01-08', 'player_of_match_id' => $winner->id]);
        $firstTimer = Player::factory()->create(['missed_games' => 0]);
        $reserve = Player::factory()->create(['missed_games' => 0]);
        $missed = Player::factory()->create(['missed_games' => 4]);
        $regular = Player::factory()->create(['missed_games' => 0]);
        foreach ([$andy, $winner, $missed, $regular] as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $older->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }
        MatchPlayer::factory()->reserve()->create(['match_id' => $recent->id, 'player_id' => $reserve->id, 'season_id' => $season->id]);

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame(
            [$andy->id, $winner->id, $firstTimer->id, $reserve->id, $missed->id],
            $result['guaranteed']->pluck('id')->all(),
        );
    }

    public function test_it_lists_every_reason_for_a_player_with_several_and_ranks_by_the_highest_weight(): void
    {
        $season = Season::factory()->create();
        $winnerWhoMissedGames = Player::factory()->create(['missed_games' => 3]);
        $missedMore = Player::factory()->create(['missed_games' => 6]);
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => $winnerWhoMissedGames->id]);
        foreach ([$winnerWhoMissedGames, $missedMore] as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertSame([$winnerWhoMissedGames->id, $missedMore->id], $result['guaranteed']->pluck('id')->all());
        $this->assertSame(
            ['Player of the Match', 'Missed games (3)'],
            $result['guaranteed']->first()->guaranteed_reasons,
        );
        $this->assertSame('Player of the Match, Missed games (3)', $result['guaranteed']->first()->guaranteed_reason);
    }

    public function test_it_caps_the_draw_at_sixteen_and_prefers_players_who_missed_more_games(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $players = Player::factory()->count(18)->sequence(fn ($sequence) => ['missed_games' => $sequence->index + 1])->create();
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertCount(16, $result['drawn']);
        $this->assertCount(16, $result['guaranteed']);
        $this->assertSame(range(18, 3), $result['drawn']->pluck('missed_games')->all());
        $this->assertEqualsCanonicalizing([1, 2], $result['reserves']->pluck('missed_games')->all());
    }

    public function test_it_flags_reserves_who_were_guaranteed_but_missed_the_cap_as_overflow(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $players = Player::factory()->count(17)->sequence(fn ($sequence) => ['missed_games' => $sequence->index + 1])->create();
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertCount(1, $result['reserves']);
        $this->assertSame(1, $result['reserves']->first()->missed_games);
        $this->assertTrue($result['reserves']->first()->is_reserve_overflow);
    }

    public function test_it_fills_the_draw_to_sixteen_with_non_guaranteed_players_and_the_rest_are_reserves(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $players = Player::factory()->count(20)->create(['missed_games' => 0]);
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertCount(16, $result['drawn']);
        $this->assertCount(4, $result['reserves']);
        $this->assertCount(0, $result['guaranteed']);
        $this->assertFalse($result['reserves']->first()->is_reserve_overflow);
        $this->assertSame([], $result['reserves']->first()->guaranteed_reasons);
        $this->assertNull($result['reserves']->first()->guaranteed_reason);
    }

    public function test_it_draws_everyone_when_there_are_fewer_than_sixteen_players(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->create(['season_id' => $season->id, 'player_of_match_id' => null]);
        $players = Player::factory()->count(10)->create(['missed_games' => 0]);
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->create(['match_id' => $match->id, 'player_id' => $player->id, 'season_id' => $season->id]);
        }

        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertCount(10, $result['drawn']);
        $this->assertCount(0, $result['reserves']);
        $this->assertCount(0, $result['guaranteed']);
    }

    public function test_it_never_duplicates_a_player_across_drawn_and_reserves(): void
    {
        $players = Player::factory()->count(20)->create();

        $result = (new GuaranteedPlayersService)->split($players);

        $allIds = $result['drawn']->pluck('id')->merge($result['reserves']->pluck('id'));
        $this->assertCount(0, $result['drawn']->pluck('id')->duplicates());
        $this->assertCount(20, $allIds->unique());
    }

    public function test_it_returns_empty_results_for_no_players(): void
    {
        $result = (new GuaranteedPlayersService)->split(Player::all());

        $this->assertCount(0, $result['drawn']);
        $this->assertCount(0, $result['reserves']);
        $this->assertCount(0, $result['guaranteed']);
    }
}
