<?php

namespace App\Http\Requests\Web\Admin\WeeklyDrawController;

use App\Http\Requests\BaseRequest;
use App\Services\Draw\PlannedGameService;
use Carbon\CarbonImmutable;
use Closure;
use InvalidArgumentException;

class PutUpdateDateRequest extends BaseRequest
{
    /**
     * @return array<string, array<int, string|Closure>>
     */
    public function rules(): array
    {
        return [
            'game_on' => ['bail', 'required', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail): void {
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
            'game_on.required' => 'Choose the date of the game.',
            'game_on.date_format' => 'The :attribute field must be a valid date.',
        ];
    }

    /**
     * @throws InvalidArgumentException
     */
    public function gameOn(): CarbonImmutable
    {
        $gameOn = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->validated('game_on'));

        if (! $gameOn instanceof CarbonImmutable) {
            throw new InvalidArgumentException('The game date could not be read.');
        }

        return $gameOn;
    }
}
