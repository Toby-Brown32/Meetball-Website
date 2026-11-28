<?php

namespace App\Http\Requests\Web\Admin\WeeklyDrawController;

use App\Http\Requests\BaseRequest;

class GetShowRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'players' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'players.array' => 'The :attribute field must be an array.',
        ];
    }

    /**
     * @return array<int, int|string>
     */
    public function selected(): array
    {
        return $this->validated('players') ?? [];
    }
}
