<?php

namespace App\Actions\Stats;

use App\Actions\BaseAction;

class ValidateMatchPlayerStatsAction extends BaseAction
{
    /**
     * @param  array<int|string, array<string, mixed>>  $players
     * @param  array<int, int|string>  $selected
     * @return array{0: array<string, string>, 1: bool}
     */
    public function handle(array $players, array $selected): array
    {
        $inputErrors = [];
        foreach ($selected as $playerId) {
            $data = $players[$playerId] ?? [];
            $played = ! empty($data['played']);
            $reserve = ! empty($data['reserve']);

            if ($played && $reserve) {
                $inputErrors['players.'.$playerId.'.played'] = 'A player cannot be both played and reserve.';
            } elseif (! $played && ! $reserve) {
                $inputErrors['players.'.$playerId.'.played'] = 'A player must be marked as either played or reserve.';
            }

            if ($played && empty($data['team'])) {
                $inputErrors['players.'.$playerId.'.team'] = 'Team is required for played players.';
            }
        }

        $playerOfMatchSeen = false;
        foreach ($selected as $playerId) {
            $data = $players[$playerId] ?? [];
            if (empty($data['player_of_match'])) {
                continue;
            }
            if ($playerOfMatchSeen) {
                $inputErrors['players.'.$playerId.'.player_of_match'] = 'Only one player can be player of the match.';
            } elseif (empty($data['played'])) {
                $inputErrors['players.'.$playerId.'.player_of_match'] = 'The player of the match must have played.';
            }
            $playerOfMatchSeen = true;
        }

        return [$inputErrors, empty($inputErrors)];
    }
}
