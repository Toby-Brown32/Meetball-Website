<?php

namespace App\Http\Requests\Web\Admin\StatsInputterController;

use App\Http\Requests\BaseRequest;
use App\Services\Stats\MatchPlayerStatsValidationService;
use Illuminate\Validation\Validator;

class PostStoreRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'players' => ['required', 'array'],
            'players.*.team' => ['nullable', 'string'],
            'players.*.played' => ['nullable'],
            'players.*.reserve' => ['nullable'],
            'players.*.player_of_match' => ['nullable'],
            'players.*.goals' => ['nullable', 'integer', 'min:0'],
            'players.*.assists' => ['nullable', 'integer', 'min:0'],
            'selected' => ['required', 'array'],
            'selected.*' => ['integer', 'exists:players,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'match_id.required' => 'The :attribute field is required.',
            'match_id.integer' => 'The :attribute field must be an integer.',
            'match_id.exists' => 'The selected :attribute is invalid.',
            'players.required' => 'The :attribute field is required.',
            'players.array' => 'The :attribute field must be an array.',
            'players.*.team.string' => 'The :attribute field must be a string.',
            'players.*.goals.integer' => 'The :attribute field must be an integer.',
            'players.*.goals.min' => 'The :attribute field must be at least :min.',
            'players.*.assists.integer' => 'The :attribute field must be an integer.',
            'players.*.assists.min' => 'The :attribute field must be at least :min.',
            'selected.required' => 'The :attribute field is required.',
            'selected.array' => 'The :attribute field must be an array.',
            'selected.*.integer' => 'The :attribute field must be an integer.',
            'selected.*.exists' => 'The selected :attribute is invalid.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$inputErrors] = app(MatchPlayerStatsValidationService::class)->validate(
                    players: $this->input('players', []),
                    selected: $this->input('selected', []),
                );

                foreach ($inputErrors as $key => $message) {
                    $validator->errors()->add($key, $message);
                }
            },
        ];
    }

    public function matchId(): int
    {
        return (int) $this->validated('match_id');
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
        return $this->validated('selected');
    }
}
