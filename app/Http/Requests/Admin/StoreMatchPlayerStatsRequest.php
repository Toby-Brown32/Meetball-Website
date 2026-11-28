<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreMatchPlayerStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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
}
