<?php

namespace Tests\Unit\Services\Draw;

use App\Models\Player;
use App\Services\Draw\WeeklyDrawOutputService;
use Carbon\Carbon;
use Tests\TestCase;

class WeeklyDrawOutputServiceTest extends TestCase
{
    public function test_it_formats_teams_and_reserves(): void
    {
        $teams = [
            'A' => ['players' => [
                (object) ['forename' => 'Ryan', 'surname' => 'Test'],
                (object) ['forename' => 'Ben', 'surname' => 'Test'],
            ]],
            'B' => ['players' => [(object) ['forename' => 'Adam', 'surname' => 'Test']]],
            'reserves' => [
                (object) ['forename' => 'Stuart', 'surname' => 'Test'],
                (object) ['forename' => 'Chris', 'surname' => 'S'],
            ],
        ];

        $output = (new WeeklyDrawOutputService)->format($teams, Carbon::parse('2026-01-22'));

        $expected = implode("\n", [
            'Teams for Thursday 22nd January 2026:',
            '',
            "Salmon's 🍣",
            'Ryan Test',
            'Ben Test',
            '',
            "Lemon's 🍋",
            'Adam Test',
            '',
            'Res1: Stuart Test',
            'Res2: Chris S',
            '',
            '18:30 Littledown pitch 5, £5 subs.',
        ]);
        $this->assertSame($expected, $output);
    }

    public function test_it_omits_reserve_lines_when_there_are_no_reserves(): void
    {
        $teams = [
            'A' => ['players' => [(object) ['forename' => 'Luke', 'surname' => 'B']]],
            'B' => ['players' => [(object) ['forename' => 'Ollie', 'surname' => 'R']]],
            'reserves' => [],
        ];

        $output = (new WeeklyDrawOutputService)->format($teams, Carbon::parse('2026-02-05'));

        $this->assertStringContainsString('Teams for Thursday 5th February 2026:', $output);
        $this->assertStringContainsString("Salmon's 🍣\nLuke B", $output);
        $this->assertStringContainsString("Lemon's 🍋\nOllie R", $output);
        $this->assertStringNotContainsString('Res1:', $output);
        $this->assertStringEndsWith('18:30 Littledown pitch 5, £5 subs.', $output);
    }

    public function test_it_tolerates_missing_team_and_reserve_keys(): void
    {
        $output = (new WeeklyDrawOutputService)->format([], Carbon::parse('2026-01-22'));

        $expected = implode("\n", [
            'Teams for Thursday 22nd January 2026:',
            '',
            "Salmon's 🍣",
            '',
            "Lemon's 🍋",
            '',
            '',
            '18:30 Littledown pitch 5, £5 subs.',
        ]);
        $this->assertSame($expected, $output);
    }

    public function test_it_trims_a_player_with_an_empty_surname(): void
    {
        $teams = [
            'A' => ['players' => [(object) ['forename' => 'Pele', 'surname' => '']]],
            'reserves' => [(object) ['forename' => '', 'surname' => 'Cher']],
        ];

        $output = (new WeeklyDrawOutputService)->format($teams, Carbon::parse('2026-01-22'));

        $this->assertStringContainsString("Salmon's 🍣\nPele\n", $output);
        $this->assertStringContainsString('Res1: Cher', $output);
    }

    public function test_it_uses_the_correct_ordinal_suffix_for_the_date(): void
    {
        $first = (new WeeklyDrawOutputService)->format([], Carbon::parse('2026-01-01'));
        $second = (new WeeklyDrawOutputService)->format([], Carbon::parse('2026-01-02'));
        $third = (new WeeklyDrawOutputService)->format([], Carbon::parse('2026-01-03'));
        $eleventh = (new WeeklyDrawOutputService)->format([], Carbon::parse('2026-01-11'));

        $this->assertStringStartsWith('Teams for Thursday 1st January 2026:', $first);
        $this->assertStringStartsWith('Teams for Friday 2nd January 2026:', $second);
        $this->assertStringStartsWith('Teams for Saturday 3rd January 2026:', $third);
        $this->assertStringStartsWith('Teams for Sunday 11th January 2026:', $eleventh);
    }

    public function test_it_accepts_player_models(): void
    {
        $teams = [
            'A' => ['players' => [Player::factory()->make(['forename' => 'Ada', 'surname' => 'Lovelace'])]],
            'B' => ['players' => []],
            'reserves' => [],
        ];

        $output = (new WeeklyDrawOutputService)->format($teams, Carbon::parse('2026-01-22'));

        $this->assertStringContainsString("Salmon's 🍣\nAda Lovelace", $output);
    }
}
