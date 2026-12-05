<?php

namespace App\Http\Requests\Web\Admin\MatchController;

use App\Enums\TeamsEnum;
use App\Http\Requests\BaseRequest;

class PutUpdateRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'match_date' => ['required', 'date_format:Y-m-d'],
            'score' => ['required', 'array'],
            'score.home_team' => ['required', 'in:Salmons,Lemons,Les Bleus,Greens'],
            'score.home_goals' => ['required', 'integer', 'min:0'],
            'score.away_team' => ['required', 'in:Salmons,Lemons,Les Bleus,Greens', 'different:score.home_team'],
            'score.away_goals' => ['required', 'integer', 'min:0'],
            'player_of_match_id' => ['nullable', 'integer', 'exists:players,id'],
            'players' => ['array'],
            'players.*' => ['array'],
            'players.*.team' => ['nullable', 'string'],
            'players.*.played' => ['nullable'],
            'players.*.reserve' => ['nullable'],
            'players.*.goals' => ['nullable', 'integer', 'min:0'],
            'players.*.assists' => ['nullable', 'integer', 'min:0'],
            'selected' => ['array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'match_date.required' => 'The :attribute field is required.',
            'match_date.date_format' => 'The :attribute field must be a valid date.',
            'score.required' => 'The :attribute field is required.',
            'score.array' => 'The :attribute field must be an array.',
            'score.home_team.required' => 'The :attribute field is required.',
            'score.home_team.in' => 'The selected :attribute is invalid.',
            'score.home_goals.required' => 'The :attribute field is required.',
            'score.home_goals.integer' => 'The :attribute field must be an integer.',
            'score.home_goals.min' => 'The :attribute field must be at least :min.',
            'score.away_team.required' => 'The :attribute field is required.',
            'score.away_team.in' => 'The selected :attribute is invalid.',
            'score.away_team.different' => 'The two teams must be different.',
            'score.away_goals.required' => 'The :attribute field is required.',
            'score.away_goals.integer' => 'The :attribute field must be an integer.',
            'score.away_goals.min' => 'The :attribute field must be at least :min.',
            'player_of_match_id.integer' => 'The :attribute field must be an integer.',
            'player_of_match_id.exists' => 'The selected :attribute is invalid.',
            'players.array' => 'The :attribute field must be an array.',
            'players.*.array' => 'The :attribute field must be an array.',
            'players.*.team.string' => 'The :attribute field must be a string.',
            'players.*.goals.integer' => 'The :attribute field must be an integer.',
            'players.*.goals.min' => 'The :attribute field must be at least :min.',
            'players.*.assists.integer' => 'The :attribute field must be an integer.',
            'players.*.assists.min' => 'The :attribute field must be at least :min.',
            'selected.array' => 'The :attribute field must be an array.',
        ];
    }

    public function matchDate(): string
    {
        return (string) $this->validated('match_date');
    }

    public function homeTeam(): TeamsEnum
    {
        return TeamsEnum::from((string) $this->validated('score.home_team'));
    }

    public function homeGoals(): int
    {
        return (int) $this->validated('score.home_goals');
    }

    public function awayTeam(): TeamsEnum
    {
        return TeamsEnum::from((string) $this->validated('score.away_team'));
    }

    public function awayGoals(): int
    {
        return (int) $this->validated('score.away_goals');
    }

    public function playerOfMatchId(): ?int
    {
        return $this->nullableInteger('player_of_match_id');
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function players(): array
    {
        return $this->validated('players') ?? [];
    }

    /**
     * @return array<int, int|string>
     */
    public function selected(): array
    {
        return $this->validated('selected') ?? [];
    }
}
