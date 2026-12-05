<?php

namespace Tests\Feature\Http\Controllers\Web\Site\MatchController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class ShowTest extends TestCase
{
    public function test_it_shows_a_match_to_a_guest(): void
    {
        $match = FootballMatch::factory()->for(Season::factory()->create())->create();

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertViewIs('matches.show')
            ->assertViewHas('match', fn ($shown) => $shown->is($match))
            ->assertSee(route('matches.index'), false);
    }

    public function test_it_returns_not_found_for_an_unknown_match(): void
    {
        $this->get(route('matches.show', 999999))->assertNotFound();
    }

    public function test_it_eager_loads_the_season_player_of_the_match_and_ordered_players(): void
    {
        $season = Season::factory()->create();
        $winner = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => $winner->id]);
        $salmon = Player::factory()->create();
        $greenReserve = Player::factory()->create();
        $greenPlayer = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($greenReserve)->create(['team' => 'Greens']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($greenPlayer)->create(['team' => 'Greens']);

        $this->get(route('matches.show', $match))
            ->assertViewHas('match', fn ($shown) => $shown->relationLoaded('season')
                && $shown->relationLoaded('playerOfTheMatch')
                && $shown->playerOfTheMatch->is($winner)
                && $shown->players->pluck('id')->all() === [$greenPlayer->id, $greenReserve->id, $salmon->id]);
    }

    public function test_it_shows_the_date_season_score_and_player_of_the_match(): void
    {
        $season = Season::factory()->create(['name' => 'Spring Season']);
        $winner = Player::factory()->create(['forename' => 'Penny', 'surname' => 'Potm']);
        $match = FootballMatch::factory()->for($season)->create([
            'match_date' => '2026-01-10',
            'salmon_goals' => 3,
            'bleu_goals' => 2,
            'lemon_goals' => null,
            'green_goals' => null,
            'player_of_match_id' => $winner->id,
        ]);

        $this->get(route('matches.show', $match))
            ->assertSeeText('Saturday, January 10, 2026')
            ->assertSeeText('Spring Season')
            ->assertSeeText('Salmons')
            ->assertSeeText('Les Bleus')
            ->assertSeeText('Penny Potm');
    }

    public function test_it_names_the_opponent_from_the_recorded_score(): void
    {
        $season = Season::factory()->create();
        $greens = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'green_goals' => 0, 'lemon_goals' => null, 'bleu_goals' => null]);
        $lemons = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'lemon_goals' => 0, 'green_goals' => null, 'bleu_goals' => null]);
        $bleus = FootballMatch::factory()->for($season)->create(['salmon_goals' => 1, 'bleu_goals' => 0, 'green_goals' => null, 'lemon_goals' => null]);

        $this->get(route('matches.show', $greens))->assertSeeText('Greens')->assertDontSeeText('Lemons')->assertDontSeeText('Les Bleus');
        $this->get(route('matches.show', $lemons))->assertSeeText('Lemons')->assertDontSeeText('Greens')->assertDontSeeText('Les Bleus');
        $this->get(route('matches.show', $bleus))->assertSeeText('Les Bleus')->assertDontSeeText('Greens')->assertDontSeeText('Lemons');
    }

    public function test_it_shows_a_match_between_two_non_salmon_teams(): void
    {
        $match = FootballMatch::factory()->for(Season::factory()->create())->create(['salmon_goals' => 0, 'bleu_goals' => 4, 'lemon_goals' => 10, 'green_goals' => null]);

        $this->get(route('matches.show', $match))
            ->assertSeeTextInOrder(['Lemons', '10', 'Les Bleus', '4'])
            ->assertDontSeeText('Salmons');
    }

    public function test_it_lists_goal_scorers_and_assist_providers(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $scorer = Player::factory()->create(['forename' => 'Gary', 'surname' => 'Goals']);
        $creator = Player::factory()->create(['forename' => 'Alan', 'surname' => 'Assists']);
        $quiet = Player::factory()->create(['forename' => 'Quentin', 'surname' => 'Quiet']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($scorer)->create(['team' => 'Salmons', 'goals' => 2, 'assists' => 0]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($creator)->create(['team' => 'Lemons', 'goals' => 0, 'assists' => 3]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($quiet)->create(['team' => 'Lemons', 'goals' => 0, 'assists' => 0]);

        $this->get(route('matches.show', $match))
            ->assertSeeText('Goal Involvements')
            ->assertSeeText('Gary Goals')
            ->assertSeeText('Alan Assists')
            ->assertViewHas('match', fn ($shown) => $shown->players->where('pivot.goals', '>', 0)->count() === 1);
    }

    public function test_it_leaves_out_goal_involvements_when_nobody_scored_or_assisted(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for(Player::factory()->create())->create(['team' => 'Salmons', 'goals' => 0, 'assists' => 0]);

        $this->get(route('matches.show', $match))->assertDontSeeText('Goal Involvements');
    }

    public function test_it_shows_the_squad_grouped_by_team_with_reserves_separately(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $salmon = Player::factory()->create(['forename' => 'Sally', 'surname' => 'Salmon']);
        $lemon = Player::factory()->create(['forename' => 'Larry', 'surname' => 'Lemon']);
        $reserve = Player::factory()->create(['forename' => 'Rita', 'surname' => 'Reserve']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($reserve)->create(['team' => 'Salmons']);

        $this->get(route('matches.show', $match))
            ->assertSeeText('Squad (3 players)')
            ->assertSeeText('Sally Salmon')
            ->assertSeeText('Larry Lemon')
            ->assertSeeText('Reserves (1)')
            ->assertSeeText('Rita Reserve');
    }

    public function test_it_shows_an_empty_squad_without_reserves_when_nobody_is_recorded(): void
    {
        $match = FootballMatch::factory()->for(Season::factory()->create())->create();

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSeeText('Squad (0 players)')
            ->assertDontSeeText('Reserves (');
    }
}
