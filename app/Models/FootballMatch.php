<?php

namespace App\Models;

use App\Enums\TeamsEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $season_id
 * @property int|null $player_of_match_id
 */
class FootballMatch extends BaseModel
{
    /** @use HasFactory<\Database\Factories\FootballMatchFactory> */
    use HasFactory;

    protected $table = 'matches';

    public function opponent(): TeamsEnum
    {
        return match (true) {
            $this->green_goals !== null => TeamsEnum::GREENS,
            $this->lemon_goals !== null => TeamsEnum::LEMONS,
            default => TeamsEnum::LES_BLEUS,
        };
    }

    public function opponentGoals(): int
    {
        return (int) ($this->green_goals ?? $this->lemon_goals ?? $this->bleu_goals ?? 0);
    }

    /**
     * @return array{0: array{team: TeamsEnum, goals: int}, 1: array{team: TeamsEnum, goals: int}}
     */
    public function sides(): array
    {
        $goalsByTeam = [];

        foreach ($this->scoredTeams() as $team) {
            $goalsByTeam[$team->value] = $this->goalsFor($team);
        }

        foreach ([TeamsEnum::SALMONS, TeamsEnum::GREENS, TeamsEnum::LES_BLEUS, TeamsEnum::LEMONS] as $team) {
            if (count($goalsByTeam) > 2 && ($goalsByTeam[$team->value] ?? null) === 0) {
                unset($goalsByTeam[$team->value]);
            }
        }

        if (count($goalsByTeam) < 2) {
            $goalsByTeam[$this->opponent()->value] ??= $this->opponentGoals();
            $goalsByTeam[TeamsEnum::SALMONS->value] ??= 0;
            $goalsByTeam = array_merge([TeamsEnum::SALMONS->value => $goalsByTeam[TeamsEnum::SALMONS->value]], $goalsByTeam);
        }

        $sides = [];

        foreach (array_slice($goalsByTeam, 0, 2, true) as $team => $goals) {
            $sides[] = ['team' => TeamsEnum::from($team), 'goals' => $goals];
        }

        return [$sides[0], $sides[1]];
    }

    /**
     * @return list<TeamsEnum>
     */
    public function scoredTeams(): array
    {
        return array_values(array_filter(
            TeamsEnum::matchOrder(),
            fn (TeamsEnum $team): bool => $this->getAttribute($team->goalsColumn()) !== null,
        ));
    }

    public function goalsFor(TeamsEnum $team): int
    {
        return (int) $this->getAttribute($team->goalsColumn());
    }

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsToMany<Player, $this> */
    public function players(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'match_player', 'match_id', 'player_id')->withPivot([
            'team',
            'played',
            'reserve',
            'goals',
            'assists',
            'player_of_match',
            'season_id',
        ]);
    }

    /** @return BelongsTo<Player, $this> */
    public function playerOfTheMatch(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_of_match_id');
    }
}
