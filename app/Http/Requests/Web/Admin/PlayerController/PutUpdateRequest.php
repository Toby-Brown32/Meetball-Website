<?php

namespace App\Http\Requests\Web\Admin\PlayerController;

use App\Http\Requests\BaseRequest;

class PutUpdateRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'forename' => ['required', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'nickname' => ['nullable', 'string', 'max:255'],
            'player_level' => ['required', 'integer', 'min:1', 'max:8'],
            'missed_games' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'forename.required' => 'The :attribute field is required.',
            'forename.string' => 'The :attribute field must be a string.',
            'forename.max' => 'The :attribute field must not be greater than :max characters.',
            'surname.required' => 'The :attribute field is required.',
            'surname.string' => 'The :attribute field must be a string.',
            'surname.max' => 'The :attribute field must not be greater than :max characters.',
            'nickname.string' => 'The :attribute field must be a string.',
            'nickname.max' => 'The :attribute field must not be greater than :max characters.',
            'player_level.required' => 'The :attribute field is required.',
            'player_level.integer' => 'The :attribute field must be an integer.',
            'player_level.min' => 'The :attribute field must be at least :min.',
            'player_level.max' => 'The :attribute field must not be greater than :max.',
            'missed_games.integer' => 'The :attribute field must be an integer.',
            'missed_games.min' => 'The :attribute field must be at least :min.',
        ];
    }

    public function forename(): string
    {
        return (string) $this->validated('forename');
    }

    public function surname(): string
    {
        return (string) $this->validated('surname');
    }

    public function nickname(): ?string
    {
        return $this->nullableString('nickname');
    }

    public function playerLevel(): int
    {
        return (int) $this->validated('player_level');
    }

    public function missedGames(int $currentMissedGames): int
    {
        return $this->nullableInteger('missed_games') ?? $currentMissedGames;
    }
}
