<?php

namespace App\Http\Requests\Web\Admin\WeeklyDrawController;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Validator;

class PutUpdateLineupRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'salmons' => ['present', 'array'],
            'salmons.*' => ['integer', 'exists:players,id'],
            'lemons' => ['present', 'array'],
            'lemons.*' => ['integer', 'exists:players,id'],
            'reserves' => ['present', 'array'],
            'reserves.*' => ['integer', 'exists:players,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'salmons.present' => 'The :attribute field is required.',
            'lemons.present' => 'The :attribute field is required.',
            'reserves.present' => 'The :attribute field is required.',
            'salmons.*.exists' => 'One of the Salmons is not a player.',
            'lemons.*.exists' => 'One of the Lemons is not a player.',
            'reserves.*.exists' => 'One of the reserves is not a player.',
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

                $everyone = [...$this->salmons(), ...$this->lemons(), ...$this->reserves()];

                if (count($everyone) !== count(array_unique($everyone))) {
                    $validator->errors()->add('salmons', 'A player can only be in one place in the lineup.');
                }
            },
        ];
    }

    /**
     * @return list<int>
     */
    public function salmons(): array
    {
        return $this->playerIds('salmons');
    }

    /**
     * @return list<int>
     */
    public function lemons(): array
    {
        return $this->playerIds('lemons');
    }

    /**
     * @return list<int>
     */
    public function reserves(): array
    {
        return $this->playerIds('reserves');
    }

    /**
     * @return list<int>
     */
    private function playerIds(string $key): array
    {
        return array_map(intval(...), array_values($this->input($key, [])));
    }
}
