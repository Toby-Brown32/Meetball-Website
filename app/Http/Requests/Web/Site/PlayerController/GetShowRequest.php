<?php

namespace App\Http\Requests\Web\Site\PlayerController;

use App\Http\Requests\BaseRequest;

class GetShowRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'season_id' => ['nullable', 'string'],
            'comparePlayer' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'season_id.string' => 'The :attribute field must be a string.',
            'comparePlayer.string' => 'The :attribute field must be a string.',
        ];
    }

    public function seasonId(): ?string
    {
        return $this->has('season_id') ? $this->nullableString('season_id') : 'all';
    }

    public function comparePlayerId(): ?string
    {
        return $this->nullableString('comparePlayer');
    }
}
