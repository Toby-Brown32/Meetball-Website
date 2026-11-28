<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Button extends Component
{
    public string $classes;

    /**
     * @param  string  $variant  "primary" (yellow), "secondary" (outline) or "danger" (red outline).
     * @param  string|null  $href  When given, the button renders as a link instead of a form button.
     */
    public function __construct(string $variant = 'primary', public ?string $href = null)
    {
        $base = 'inline-flex items-center justify-center rounded-full px-6 py-2.5 font-semibold transition-colors';

        $this->classes = $base.' '.match ($variant) {
            'danger' => 'border border-team-salmons text-team-salmons hover:bg-team-salmons hover:text-ink',
            'secondary' => 'border border-white/25 text-white hover:border-brand hover:text-brand',
            default => 'bg-brand text-[#50482D] hover:bg-[#50482D] hover:text-brand',
        };
    }

    public function render(): View
    {
        return view('components.button');
    }
}
