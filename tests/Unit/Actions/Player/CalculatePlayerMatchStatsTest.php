<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\CalculatePlayerMatchStats;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class CalculatePlayerMatchStatsTest extends TestCase
{
    public function test_it_returns_the_played_rows_and_their_matches_keyed_by_match_id(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $playedMatch = FootballMatch::factory()->for($season)->create();
        $reserveMatch = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->played()->for($playedMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus', 'goals' => 2]);
        MatchPlayer::factory()->reserve()->for($reserveMatch, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        [$matchPlayers, $matches] = (new CalculatePlayerMatchStats)($player);

        $this->assertCount(1, $matchPlayers);
        $this->assertSame($playedMatch->id, $matchPlayers->first()->match_id);
        $this->assertSame('Les Bleus', $matchPlayers->first()->team);
        $this->assertEquals(2, $matchPlayers->first()->goals);
        $this->assertSame([$playedMatch->id], $matches->keys()->all());
        $this->assertSame($playedMatch->id, $matches[$playedMatch->id]->id);
    }

    public function test_it_includes_the_match_scores_on_the_returned_matches(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        [, $matches] = (new CalculatePlayerMatchStats)($player);

        $this->assertEquals(3, $matches[$match->id]->bleu_goals);
        $this->assertEquals(1, $matches[$match->id]->salmon_goals);
        $this->assertNull($matches[$match->id]->lemon_goals);
    }

    public function test_it_only_returns_rows_for_the_given_player(): void
    {
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        $teammate = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($teammate)->create();
        MatchPlayer::factory()->played()->for($otherMatch, 'match')->for($season)->for($teammate)->create();

        [$matchPlayers, $matches] = (new CalculatePlayerMatchStats)($player);

        $this->assertSame([$player->id], $matchPlayers->pluck('player_id')->all());
        $this->assertSame([$match->id], $matches->keys()->all());
    }

    public function test_it_filters_rows_and_matches_by_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create();

        [$matchPlayers, $matches] = (new CalculatePlayerMatchStats)($player, $firstSeason->id);

        $this->assertSame([$firstMatch->id], $matchPlayers->pluck('match_id')->all());
        $this->assertSame([$firstMatch->id], $matches->keys()->all());
    }

    public function test_it_returns_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $player = Player::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($player)->create();
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($player)->create();

        [$matchPlayers, $matches] = (new CalculatePlayerMatchStats)($player, 'all');

        $this->assertCount(2, $matchPlayers);
        $this->assertEqualsCanonicalizing([$firstMatch->id, $secondMatch->id], $matches->keys()->all());
    }

    public function test_it_returns_empty_collections_for_a_player_with_no_appearances(): void
    {
        $player = Player::factory()->create();
        FootballMatch::factory()->create();

        [$matchPlayers, $matches] = (new CalculatePlayerMatchStats)($player);

        $this->assertCount(0, $matchPlayers);
        $this->assertCount(0, $matches);
    }
}
