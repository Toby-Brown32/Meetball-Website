<?php

namespace App\Http\Requests\Web\Admin\MatchController;

use App\Http\Requests\BaseRequest;

class PostStoreRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'season_id' => ['required', 'exists:seasons,id'],
            'match_date' => ['required', 'date'],
            'salmon_goals' => ['nullable', 'integer', 'min:0'],
            'bleu_goals' => ['nullable', 'integer', 'min:0'],
            'lemon_goals' => ['nullable', 'integer', 'min:0'],
            'green_goals' => ['nullable', 'integer', 'min:0'],
            'player_of_match_id' => ['nullable', 'exists:players,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'season_id.required' => 'The :attribute field is required.',
            'season_id.exists' => 'The selected :attribute is invalid.',
            'match_date.required' => 'The :attribute field is required.',
            'match_date.date' => 'The :attribute field must be a valid date.',
            'salmon_goals.integer' => 'The :attribute field must be an integer.',
            'salmon_goals.min' => 'The :attribute field must be at least :min.',
            'bleu_goals.integer' => 'The :attribute field must be an integer.',
            'bleu_goals.min' => 'The :attribute field must be at least :min.',
            'lemon_goals.integer' => 'The :attribute field must be an integer.',
            'lemon_goals.min' => 'The :attribute field must be at least :min.',
            'green_goals.integer' => 'The :attribute field must be an integer.',
            'green_goals.min' => 'The :attribute field must be at least :min.',
            'player_of_match_id.exists' => 'The selected :attribute is invalid.',
        ];
    }

    public function seasonId(): int
    {
        return (int) $this->validated('season_id');
    }

    public function matchDate(): string
    {
        return (string) $this->validated('match_date');
    }

    public function salmonGoals(): ?int
    {
        return $this->nullableInteger('salmon_goals');
    }

    public function bleuGoals(): ?int
    {
        return $this->nullableInteger('bleu_goals');
    }

    public function lemonGoals(): ?int
    {
        return $this->nullableInteger('lemon_goals');
    }

    public function greenGoals(): ?int
    {
        return $this->nullableInteger('green_goals');
    }

    public function playerOfMatchId(): ?int
    {
        return $this->nullableInteger('player_of_match_id');
    }
}
