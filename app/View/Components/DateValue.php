<?php

namespace App\View\Components;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class DateValue extends Component
{
    public string $formatted;

    /**
     * @param  CarbonInterface|string  $date  The calendar date to show.
     * @param  string  $style  One of 'weekday-short-month' (Thursday, Jan 01, 2026), 'weekday-long-month' (Thursday, January 01, 2026) or 'long-month' (January 01, 2026).
     */
    public function __construct(CarbonInterface|string $date, string $style = 'weekday-short-month')
    {
        $this->formatted = Carbon::parse($date)->format(match ($style) {
            'weekday-long-month' => 'l, F d, Y',
            'long-month' => 'F d, Y',
            default => 'l, M d, Y',
        });
    }

    public function render(): View
    {
        return view('components.date-value');
    }
}
