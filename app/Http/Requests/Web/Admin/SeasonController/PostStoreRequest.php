<?php

namespace App\Http\Requests\Web\Admin\SeasonController;

use App\Http\Requests\BaseRequest;

class PostStoreRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The :attribute field is required.',
            'name.string' => 'The :attribute field must be a string.',
            'name.max' => 'The :attribute field must not be greater than :max characters.',
            'start_date.required' => 'The :attribute field is required.',
            'start_date.date' => 'The :attribute field must be a valid date.',
            'end_date.required' => 'The :attribute field is required.',
            'end_date.date' => 'The :attribute field must be a valid date.',
            'end_date.after' => 'The :attribute field must be a date after :date.',
        ];
    }

    public function seasonName(): string
    {
        return (string) $this->validated('name');
    }

    public function startDate(): string
    {
        return (string) $this->validated('start_date');
    }

    public function endDate(): string
    {
        return (string) $this->validated('end_date');
    }
}
