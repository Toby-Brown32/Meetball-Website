<?php

namespace Tests\Unit\Actions\Matches;

use App\Actions\Matches\SaveMatchAppearanceAction;
use App\Actions\Player\AdjustMissedGamesAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class SaveMatchAppearanceActionTest extends TestCase
{
    public function test_it_creates_the_appearance_with_every_given_value(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();

        $appearance = SaveMatchAppearanceAction::run(matchId: $match->id, seasonId: $season->id, playerId: $player->id, team: 'Lemons', played: true, reserve: false, goals: 2, assists: 1, playerOfMatch: true);

        $saved = MatchPlayer::sole();
        $this->assertTrue($saved->is($appearance));
        $this->assertSame(
            [$match->id, $player->id, $season->id, 'Lemons', true, false, 2, 1, true],
            [$saved->match_id, $saved->player_id, $saved->season_id, $saved->team, $saved->played, $saved->reserve, $saved->goals, $saved->assists, $saved->player_of_match],
        );
    }

    public function test_it_updates_the_existing_appearance_instead_of_adding_another(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons', 'goals' => 0]);

        SaveMatchAppearanceAction::run(matchId: $match->id, seasonId: $season->id, playerId: $player->id, team: 'Greens', played: true, reserve: false, goals: 4, assists: 0, playerOfMatch: false);

        $saved = MatchPlayer::sole();
        $this->assertSame(['Greens', 4], [$saved->team, $saved->goals]);
    }

    public function test_it_keeps_a_missing_team_as_null(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();

        SaveMatchAppearanceAction::run(matchId: $match->id, seasonId: $season->id, playerId: $player->id, team: null, played: false, reserve: true, goals: 0, assists: 0, playerOfMatch: false);

        $this->assertNull(MatchPlayer::sole()->team);
    }

    public function test_it_reports_a_new_reserve_as_a_newly_missed_game(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        AdjustMissedGamesAction::shouldRun()->once()->with($player->id, false, true);

        SaveMatchAppearanceAction::run(matchId: $match->id, seasonId: $season->id, playerId: $player->id, team: null, played: false, reserve: true, goals: 0, assists: 0, playerOfMatch: false);
    }

    public function test_it_reports_a_resubmitted_reserve_as_already_missed(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create();
        AdjustMissedGamesAction::shouldRun()->once()->with($player->id, true, true);

        SaveMatchAppearanceAction::run(matchId: $match->id, seasonId: $season->id, playerId: $player->id, team: null, played: false, reserve: true, goals: 0, assists: 0, playerOfMatch: false);
    }

    public function test_it_reports_a_reserve_corrected_to_played_as_no_longer_missed(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create();
        AdjustMissedGamesAction::shouldRun()->once()->with($player->id, true, false);

        SaveMatchAppearanceAction::run(matchId: $match->id, seasonId: $season->id, playerId: $player->id, team: 'Salmons', played: true, reserve: false, goals: 0, assists: 0, playerOfMatch: false);
    }
}
