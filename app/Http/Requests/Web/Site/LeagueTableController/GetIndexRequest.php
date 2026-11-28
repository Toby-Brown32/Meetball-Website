<?php

namespace App\Http\Requests\Web\Site\LeagueTableController;

use App\Http\Requests\BaseRequest;

class GetIndexRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'season_id' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'season_id.string' => 'The :attribute field must be a string.',
            'type.string' => 'The :attribute field must be a string.',
        ];
    }

    public function seasonId(): ?string
    {
        return $this->nullableString('season_id');
    }

    public function type(): ?string
    {
        return $this->has('type') ? $this->nullableString('type') : 'teams';
    }
}
