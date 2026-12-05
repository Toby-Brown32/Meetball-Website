<?php

namespace App\Services\Stats;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\Player;
use Illuminate\Support\Collection;

class MatchSheetService
{
    /**
     * @param  Collection<int|string, mixed>  $matchPlayers
     * @return array{0: array{team: TeamsEnum, goals: int}, 1: array{team: TeamsEnum, goals: int}}
     */
    public function sidesFor(FootballMatch $match, Collection $matchPlayers): array
    {
        $scoredTeams = $match->scoredTeams();

        if (count($scoredTeams) === 2) {
            return $match->sides();
        }

        $playerTeams = array_filter(TeamsEnum::matchOrder(), fn (TeamsEnum $team): bool => $matchPlayers->contains('team', $team->value));
        $fallbackTeams = array_column($match->sides(), 'team');
        $candidateTeams = count($scoredTeams) > 2
            ? [...array_filter($scoredTeams, fn (TeamsEnum $team): bool => in_array($team, $playerTeams, true)), ...$fallbackTeams]
            : [...$scoredTeams, ...$playerTeams, ...$fallbackTeams];
        $chosenTeams = [];

        foreach ($candidateTeams as $team) {
            if (count($chosenTeams) < 2 && ! in_array($team, $chosenTeams, true)) {
                $chosenTeams[] = $team;
            }
        }

        $orderedTeams = array_values(array_filter(TeamsEnum::matchOrder(), fn (TeamsEnum $team): bool => in_array($team, $chosenTeams, true)));

        return [
            ['team' => $orderedTeams[0], 'goals' => $match->goalsFor($orderedTeams[0])],
            ['team' => $orderedTeams[1], 'goals' => $match->goalsFor($orderedTeams[1])],
        ];
    }

    /**
     * @param  Collection<int, Player>  $players
     * @param  array{0: array{team: TeamsEnum, goals: int}, 1: array{team: TeamsEnum, goals: int}}  $sides
     * @param  array<string, mixed>  $oldInput
     * @return array{players: list<array{id: int, name: string, nickname: string|null, missed: int, team: string|null, status: string, goals: int, assists: int}>, score: array{homeTeam: string, homeGoals: int, awayTeam: string, awayGoals: int}, potmId: int|null}
     */
    public function sheet(FootballMatch $match, Collection $players, array $sides, array $oldInput = []): array
    {
        $hasOldInput = isset($oldInput['selected']) && is_array($oldInput['selected']);
        $rows = [];
        $appearancePotmId = null;

        foreach ($players as $player) {
            $row = $hasOldInput ? $this->rowFromInput($player, $oldInput) : $this->rowFromAppearance($player);

            if (! $hasOldInput && $player->getRelation('appearance')?->player_of_match) {
                $appearancePotmId ??= $player->id;
            }

            $rows[] = $row;
        }

        $score = $oldInput['score'] ?? [];

        return [
            'players' => $rows,
            'score' => [
                'homeTeam' => (string) ($score['home_team'] ?? $sides[0]['team']->value),
                'homeGoals' => (int) ($score['home_goals'] ?? $sides[0]['goals']),
                'awayTeam' => (string) ($score['away_team'] ?? $sides[1]['team']->value),
                'awayGoals' => (int) ($score['away_goals'] ?? $sides[1]['goals']),
            ],
            'potmId' => $this->nullableId($hasOldInput ? ($oldInput['player_of_match_id'] ?? null) : ($match->player_of_match_id ?? $appearancePotmId)),
        ];
    }

    /**
     * @return array{id: int, name: string, nickname: string|null, missed: int, team: string|null, status: string, goals: int, assists: int}
     */
    private function rowFromAppearance(Player $player): array
    {
        $appearance = $player->getRelation('appearance');

        if ($appearance === null) {
            return $this->row($player, 'out', null, 0, 0);
        }

        $status = match (true) {
            (bool) $appearance->played => 'played',
            (bool) $appearance->reserve => 'reserve',
            default => 'out',
        };

        return $this->row($player, $status, $status === 'played' ? $appearance->team : null, (int) $appearance->goals, (int) $appearance->assists);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{id: int, name: string, nickname: string|null, missed: int, team: string|null, status: string, goals: int, assists: int}
     */
    private function rowFromInput(Player $player, array $input): array
    {
        $selected = array_map('strval', $input['selected']);
        $data = $input['players'][$player->id] ?? [];

        $status = match (true) {
            ! in_array((string) $player->id, $selected, true) => 'out',
            ! empty($data['played']) => 'played',
            ! empty($data['reserve']) => 'reserve',
            default => 'out',
        };

        $team = $status === 'played' && ($data['team'] ?? '') !== '' ? (string) $data['team'] : null;

        return $this->row($player, $status, $team, (int) ($data['goals'] ?? 0), (int) ($data['assists'] ?? 0));
    }

    /**
     * @return array{id: int, name: string, nickname: string|null, missed: int, team: string|null, status: string, goals: int, assists: int}
     */
    private function row(Player $player, string $status, ?string $team, int $goals, int $assists): array
    {
        return [
            'id' => $player->id,
            'name' => trim($player->forename.' '.$player->surname),
            'nickname' => $player->nickname,
            'missed' => (int) $player->missed_games,
            'team' => $team,
            'status' => $status,
            'goals' => $status === 'out' ? 0 : $goals,
            'assists' => $status === 'out' ? 0 : $assists,
        ];
    }

    private function nullableId(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
