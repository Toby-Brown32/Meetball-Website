<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class StatCard extends Component
{
    public string $containerClass;

    public string $labelClass;

    public string $valueClass;

    /**
     * @param  string  $label  The caption above the value.
     * @param  string|int|float  $value  The statistic to show.
     * @param  int  $delay  Milliseconds (before scaling) to wait before the card fades in.
     * @param  bool  $compactOnMobile  Whether to use smaller spacing and text on small screens.
     */
    public function __construct(
        public string $label,
        public string|int|float $value,
        public int $delay = 0,
        bool $compactOnMobile = false,
    ) {
        $this->containerClass = $compactOnMobile ? 'rounded-lg sm:rounded-xl p-2 sm:p-4' : 'rounded-xl p-4';
        $this->labelClass = $compactOnMobile ? 'text-[11px] sm:text-sm' : 'text-sm';
        $this->valueClass = $compactOnMobile ? 'text-base sm:text-2xl' : 'text-2xl';
    }

    public function render(): View
    {
        return view('components.stat-card');
    }
}
