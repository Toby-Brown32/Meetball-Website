<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class IndexTest extends TestCase
{
    public function test_it_lists_every_match_newest_first_with_all_seasons_newest_first(): void
    {
        $this->actingAsAdministrator();
        $oldSeason = Season::factory()->create(['name' => 'Old Season', 'created_at' => '2025-01-01']);
        $newSeason = Season::factory()->create(['name' => 'New Season', 'created_at' => '2026-01-01']);
        $oldest = FootballMatch::factory()->for($oldSeason)->create(['match_date' => '2025-03-01']);
        $newest = FootballMatch::factory()->for($newSeason)->create(['match_date' => '2026-01-10']);
        $middle = FootballMatch::factory()->for($newSeason)->create(['match_date' => '2026-01-03']);

        $this->get(route('admin.matches.index'))
            ->assertOk()
            ->assertViewIs('admin.matches.index')
            ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$newest->id, $middle->id, $oldest->id])
            ->assertViewHas('seasons', fn ($seasons) => $seasons->pluck('id')->all() === [$newSeason->id, $oldSeason->id])
            ->assertViewHas('seasonId', fn ($value) => $value === null)
            ->assertSeeText('Match History')
            ->assertSeeText('Old Season')
            ->assertSeeText('New Season');
    }

    public function test_it_filters_matches_by_season(): void
    {
        $this->actingAsAdministrator();
        $wanted = Season::factory()->create();
        $other = Season::factory()->create();
        $inSeason = FootballMatch::factory()->for($wanted)->create();
        FootballMatch::factory()->for($other)->create();

        $this->get(route('admin.matches.index', ['season_id' => $wanted->id]))
            ->assertOk()
            ->assertViewHas('matches', fn ($matches) => $matches->pluck('id')->all() === [$inSeason->id])
            ->assertViewHas('seasonId', (string) $wanted->id)
            ->assertSeeText('Clear');
    }

    public function test_it_shows_each_matchs_opponent_score_player_of_the_match_and_player_count(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $winner = Player::factory()->create(['forename' => 'Wendy', 'surname' => 'Winner']);
        $other = Player::factory()->create();
        $greens = FootballMatch::factory()->for($season)->create([
            'match_date' => '2026-02-02', 'salmon_goals' => 1, 'green_goals' => 4, 'lemon_goals' => null, 'bleu_goals' => null,
            'player_of_match_id' => $winner->id,
        ]);
        FootballMatch::factory()->for($season)->create([
            'match_date' => '2026-01-01', 'salmon_goals' => 2, 'lemon_goals' => 0, 'green_goals' => null, 'bleu_goals' => null,
            'player_of_match_id' => null,
        ]);
        MatchPlayer::factory()->played()->for($greens, 'match')->for($season)->for($winner)->create();
        MatchPlayer::factory()->played()->for($greens, 'match')->for($season)->for($other)->create();

        $this->get(route('admin.matches.index'))
            ->assertSeeText('Greens')
            ->assertSeeText('Lemons')
            ->assertSeeText('Wendy Winner')
            ->assertSeeText('2 players')
            ->assertSeeText('0 players')
            ->assertSee(route('admin.matches.edit', $greens), false);
    }

    public function test_it_shows_an_empty_message_when_no_match_fits_the_filter(): void
    {
        $this->actingAsAdministrator();
        $emptySeason = Season::factory()->create();
        FootballMatch::factory()->for(Season::factory()->create())->create();

        $this->get(route('admin.matches.index', ['season_id' => $emptySeason->id]))
            ->assertOk()
            ->assertViewHas('matches', fn ($matches) => $matches->isEmpty())
            ->assertSeeText('No matches found');
    }
}
