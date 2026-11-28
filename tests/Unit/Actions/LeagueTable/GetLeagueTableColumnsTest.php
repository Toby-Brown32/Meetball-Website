<?php

namespace Tests\Unit\Actions\LeagueTable;

use App\Actions\LeagueTable\GetLeagueTableColumns;
use Tests\TestCase;

class GetLeagueTableColumnsTest extends TestCase
{
    public function test_it_returns_the_team_columns_by_default(): void
    {
        $columns = (new GetLeagueTableColumns)();

        $this->assertSame(
            ['Team', 'Played', 'Won', 'Drawn', 'Lost', 'GF', 'GA', 'GD', 'Points'],
            array_column($columns, 'label'),
        );
        $this->assertSame(
            ['team', 'played', 'won', 'drawn', 'lost', 'gf', 'ga', 'gd', 'points'],
            array_column($columns, 'key'),
        );
    }

    public function test_it_returns_the_team_columns_when_players_is_false(): void
    {
        $columns = (new GetLeagueTableColumns)(false);

        $this->assertSame('Team', $columns[0]['label']);
        $this->assertArrayNotHasKey('render', $columns[0]);
    }

    public function test_it_hides_the_detail_columns_below_the_large_breakpoint(): void
    {
        $columns = (new GetLeagueTableColumns)(false);

        $hidden = array_column(array_filter($columns, fn (array $column): bool => ($column['hideBelowLg'] ?? false) === true), 'label');
        $this->assertSame(['Drawn', 'Lost', 'GF', 'GA'], array_values($hidden));
    }

    public function test_it_returns_the_player_columns_when_players_is_true(): void
    {
        $columns = (new GetLeagueTableColumns)(true);

        $this->assertSame(['Player', 'Played', 'Wins', 'Points'], array_column($columns, 'label'));
        $this->assertSame(['player', 'played', 'wins', 'points'], array_column($columns, 'key'));
        $this->assertIsCallable($columns[0]['render']);
    }

    public function test_the_player_column_links_to_the_profile_when_the_row_has_an_id(): void
    {
        $column = (new GetLeagueTableColumns)(true)[0];

        $html = $column['render'](['player_id' => 1, 'player' => 'Test Player']);

        $this->assertSame(
            '<a href="'.route('players.show', 1).'" class="text-[#EAD63D] hover:underline">Test Player</a>',
            $html,
        );
    }

    public function test_the_player_column_renders_plain_text_when_the_row_has_no_id(): void
    {
        $column = (new GetLeagueTableColumns)(true)[0];

        $this->assertSame('Test Player', $column['render'](['player' => 'Test Player']));
    }

    public function test_the_player_column_escapes_html_in_names(): void
    {
        $column = (new GetLeagueTableColumns)(true)[0];

        $linked = $column['render'](['player_id' => 1, 'player' => '<script>alert(1)</script>']);
        $plain = $column['render'](['player' => '<b>Bold</b>']);

        $this->assertStringNotContainsString('<script>', $linked);
        $this->assertStringContainsString('&lt;script&gt;', $linked);
        $this->assertSame('&lt;b&gt;Bold&lt;/b&gt;', $plain);
    }
}
