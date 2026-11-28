<?php

namespace App\Services\Stats;

use App\Models\FootballMatch;
use App\Models\Player;
use Illuminate\Support\Collection;

class MatchSheetService
{
    /**
     * @param  Collection<int|string, mixed>  $matchPlayers
     */
    public function opponentFor(FootballMatch $match, Collection $matchPlayers): string
    {
        $isLemonsMatch = $match->lemon_goals !== null || ($match->bleu_goals === null && $matchPlayers->contains('team', 'Lemons'));

        return $match->green_goals !== null ? 'Greens' : ($isLemonsMatch ? 'Lemons' : 'Les Bleus');
    }

    public function opponentGoalsFor(FootballMatch $match): int
    {
        return (int) ($match->green_goals ?? $match->lemon_goals ?? $match->bleu_goals ?? 0);
    }

    /**
     * @param  Collection<int, Player>  $players
     * @param  array<string, mixed>  $oldInput
     * @return array{players: list<array{id: int, name: string, nickname: string|null, missed: int, team: string|null, status: string, goals: int, assists: int}>, score: array{salmons: int, opponent: string, opponentGoals: int}, potmId: int|null}
     */
    public function sheet(FootballMatch $match, Collection $players, string $opponent, int $opponentGoals, array $oldInput = []): array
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
                'salmons' => (int) ($score['salmon_goals'] ?? $match->salmon_goals ?? 0),
                'opponent' => (string) ($score['opponent'] ?? $opponent),
                'opponentGoals' => (int) ($score['opponent_goals'] ?? $opponentGoals),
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
