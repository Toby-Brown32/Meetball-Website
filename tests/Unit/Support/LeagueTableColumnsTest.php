<?php

namespace Tests\Unit\Support;

use App\Support\LeagueTableColumns;
use Tests\TestCase;

class LeagueTableColumnsTest extends TestCase
{
    public function test_it_returns_the_team_columns(): void
    {
        $columns = LeagueTableColumns::for(false);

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
        $columns = LeagueTableColumns::for(false);

        $this->assertSame('Team', $columns[0]['label']);
        $this->assertStringContainsString('border-team-salmons', $columns[0]['render'](['team' => 'Salmons']));
        $this->assertStringContainsString('Les Bleus', $columns[0]['render'](['team' => 'Les Bleus']));
        $this->assertStringContainsString('&lt;b&gt;', $columns[0]['render'](['team' => '<b>']));
    }

    public function test_it_hides_the_detail_columns_below_the_large_breakpoint(): void
    {
        $columns = LeagueTableColumns::for(false);

        $hidden = array_column(array_filter($columns, fn (array $column): bool => ($column['hideBelowLg'] ?? false) === true), 'label');
        $this->assertSame(['Drawn', 'Lost', 'GF', 'GA'], array_values($hidden));
    }

    public function test_it_returns_the_player_columns_when_players_is_true(): void
    {
        $columns = LeagueTableColumns::for(true);

        $this->assertSame(['#', 'Player', 'Played', 'Wins', 'Points'], array_column($columns, 'label'));
        $this->assertSame(['rank', 'player', 'played', 'wins', 'points'], array_column($columns, 'key'));
        $this->assertIsCallable($columns[1]['render']);
    }

    public function test_the_rank_column_counts_from_one(): void
    {
        $column = LeagueTableColumns::for(true)[0];

        $this->assertStringContainsString('>1</span>', $column['render']([], 0));
        $this->assertStringContainsString('>3</span>', $column['render']([], 2));
    }

    public function test_the_player_column_links_to_the_profile_when_the_row_has_an_id(): void
    {
        $column = LeagueTableColumns::for(true)[1];

        $html = $column['render'](['player_id' => 1, 'player' => 'Test Player']);

        $this->assertSame(
            '<a href="'.route('players.show', 1).'" class="text-white hover:text-brand">Test Player</a>',
            $html,
        );
    }

    public function test_the_player_column_renders_plain_text_when_the_row_has_no_id(): void
    {
        $column = LeagueTableColumns::for(true)[1];

        $this->assertSame('Test Player', $column['render'](['player' => 'Test Player']));
    }

    public function test_the_player_column_escapes_html_in_names(): void
    {
        $column = LeagueTableColumns::for(true)[1];

        $linked = $column['render'](['player_id' => 1, 'player' => '<script>alert(1)</script>']);
        $plain = $column['render'](['player' => '<b>Bold</b>']);

        $this->assertStringNotContainsString('<script>', $linked);
        $this->assertStringContainsString('&lt;script&gt;', $linked);
        $this->assertSame('&lt;b&gt;Bold&lt;/b&gt;', $plain);
    }
}
