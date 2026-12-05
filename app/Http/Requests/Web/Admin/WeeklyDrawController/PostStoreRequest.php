<?php

namespace App\Http\Requests\Web\Admin\WeeklyDrawController;

use App\Http\Requests\BaseRequest;
use App\Services\Draw\PlannedGameService;
use Carbon\CarbonImmutable;
use Closure;

class PostStoreRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string|Closure>>
     */
    public function rules(): array
    {
        return [
            'players' => ['nullable', 'array'],
            'redraw' => ['nullable'],
            'game_on' => ['bail', 'nullable', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail): void {
                $plannedGames = app(PlannedGameService::class);

                if (! $plannedGames->canDrawOn((string) $value, $plannedGames->openGame())) {
                    $fail('Pick a date after the last match that no other draw is already on.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'players.array' => 'The :attribute field must be an array.',
            'game_on.date_format' => 'The :attribute field must be a valid date.',
        ];
    }

    /**
     * @return array<int, int|string>
     */
    public function selected(): array
    {
        return $this->validated('players') ?? [];
    }

    public function redraw(): bool
    {
        return (bool) ($this->validated('redraw') ?? false);
    }

    public function gameOn(): ?CarbonImmutable
    {
        $gameOn = $this->validated('game_on');

        return is_string($gameOn) && $gameOn !== '' ? (CarbonImmutable::createFromFormat('!Y-m-d', $gameOn) ?: null) : null;
    }
}
