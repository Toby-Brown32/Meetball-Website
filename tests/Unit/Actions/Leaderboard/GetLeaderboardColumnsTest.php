<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetLeaderboardColumns;
use Tests\TestCase;

class GetLeaderboardColumnsTest extends TestCase
{
    public function test_it_starts_with_a_rank_and_a_name_column(): void
    {
        $columns = (new GetLeaderboardColumns)('goals');

        $this->assertSame(['#', 'Name'], array_slice(array_column($columns, 'label'), 0, 2));
        $this->assertSame(['rank', 'name'], array_slice(array_column($columns, 'key'), 0, 2));
    }

    public function test_it_adds_a_single_column_named_after_the_stat(): void
    {
        $columns = (new GetLeaderboardColumns)('goal_involvements');

        $this->assertCount(3, $columns);
        $this->assertSame('Goal involvements', $columns[2]['label']);
        $this->assertSame('goal_involvements', $columns[2]['key']);
        $this->assertSame('right', $columns[2]['align']);
        $this->assertArrayNotHasKey('render', $columns[2]);
    }

    public function test_it_labels_each_stat_from_its_key(): void
    {
        $assists = (new GetLeaderboardColumns)('assists');
        $teamGoals = (new GetLeaderboardColumns)('team_goals_for');
        $playerOfMatch = (new GetLeaderboardColumns)('player_of_match');

        $this->assertSame('Assists', $assists[2]['label']);
        $this->assertSame('Team goals for', $teamGoals[2]['label']);
        $this->assertSame('Player of match', $playerOfMatch[2]['label']);
    }

    public function test_it_adds_matches_played_and_played_percentage_columns_for_matches_played(): void
    {
        $columns = (new GetLeaderboardColumns)('matches_played');

        $this->assertSame(['#', 'Name', 'Matches Played', 'Played %'], array_column($columns, 'label'));
        $this->assertSame(['rank', 'name', 'played', 'played_pct'], array_column($columns, 'key'));
    }

    public function test_it_does_not_leak_columns_between_stats(): void
    {
        $goals = array_column((new GetLeaderboardColumns)('goals'), 'label');
        $matchesPlayed = array_column((new GetLeaderboardColumns)('matches_played'), 'label');
        $assists = array_column((new GetLeaderboardColumns)('assists'), 'label');

        $this->assertNotContains('Matches Played', $goals);
        $this->assertContains('Matches Played', $matchesPlayed);
        $this->assertNotContains('Matches Played', $assists);
        $this->assertNotContains('Played %', $assists);
    }

    public function test_the_rank_column_renders_the_row_position_starting_at_one(): void
    {
        $rank = (new GetLeaderboardColumns)('goals')[0];

        $this->assertSame(1, $rank['render']((object) [], 0));
        $this->assertSame(4, $rank['render']((object) [], 3));
    }

    public function test_the_name_column_renders_a_link_to_the_player_profile(): void
    {
        $name = (new GetLeaderboardColumns)('goals')[1];

        $html = $name['render']((object) ['id' => 12, 'forename' => 'Alice', 'surname' => 'Smith'], 0);

        $this->assertSame(
            '<a href="'.route('players.show', 12).'" class="text-[#EAD63D] hover:underline">Alice Smith</a>',
            $html,
        );
    }

    public function test_the_name_column_escapes_html_in_player_names(): void
    {
        $name = (new GetLeaderboardColumns)('goals')[1];

        $html = $name['render']((object) ['id' => 1, 'forename' => '<script>', 'surname' => 'O\'Neil'], 0);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_the_played_percentage_column_renders_with_a_percent_sign(): void
    {
        $playedPercentage = (new GetLeaderboardColumns)('matches_played')[3];

        $this->assertSame('66.7%', $playedPercentage['render']((object) ['played_pct' => 66.7], 0));
    }
}
