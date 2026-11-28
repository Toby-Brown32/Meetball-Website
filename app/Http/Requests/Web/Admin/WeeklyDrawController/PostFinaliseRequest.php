<?php

namespace App\Http\Requests\Web\Admin\WeeklyDrawController;

use App\Http\Requests\BaseRequest;

class PostFinaliseRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'season_id' => ['required', 'integer', 'exists:seasons,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'season_id.required' => 'Choose the season this game belongs to.',
            'season_id.integer' => 'The :attribute field must be an integer.',
            'season_id.exists' => 'The selected :attribute is invalid.',
        ];
    }

    public function seasonId(): int
    {
        return (int) $this->validated('season_id');
    }
}
