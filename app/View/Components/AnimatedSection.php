<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AnimatedSection extends Component
{
    /**
     * @param  int  $delay  Milliseconds to wait before the section fades in.
     */
    public function __construct(public int $delay = 0) {}

    public function render(): View
    {
        return view('components.animated-section');
    }
}
