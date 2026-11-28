<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ButtonLink extends Component
{
    /**
     * @param  string  $href  The link target.
     * @param  string  $class  Extra classes appended to the button.
     */
    public function __construct(public string $href, public string $class = '') {}

    public function render(): View
    {
        return view('components.button-link');
    }
}
