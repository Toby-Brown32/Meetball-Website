<?php

namespace App\Http\Requests\Web\Admin\MatchController;

use App\Http\Requests\BaseRequest;

class PutUpdateRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'array'],
            'score.opponent' => ['required', 'in:Les Bleus,Lemons,Greens'],
            'score.salmon_goals' => ['required', 'integer', 'min:0'],
            'score.opponent_goals' => ['required', 'integer', 'min:0'],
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
            'score.required' => 'The :attribute field is required.',
            'score.array' => 'The :attribute field must be an array.',
            'score.opponent.required' => 'The :attribute field is required.',
            'score.opponent.in' => 'The selected :attribute is invalid.',
            'score.salmon_goals.required' => 'The :attribute field is required.',
            'score.salmon_goals.integer' => 'The :attribute field must be an integer.',
            'score.salmon_goals.min' => 'The :attribute field must be at least :min.',
            'score.opponent_goals.required' => 'The :attribute field is required.',
            'score.opponent_goals.integer' => 'The :attribute field must be an integer.',
            'score.opponent_goals.min' => 'The :attribute field must be at least :min.',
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

    public function opponent(): string
    {
        return (string) $this->validated('score.opponent');
    }

    public function salmonGoals(): int
    {
        return (int) $this->validated('score.salmon_goals');
    }

    public function opponentGoals(): int
    {
        return (int) $this->validated('score.opponent_goals');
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
