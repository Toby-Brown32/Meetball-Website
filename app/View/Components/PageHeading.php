<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PageHeading extends Component
{
    /**
     * @param  string  $title  The page's main heading.
     */
    public function __construct(public string $title) {}

    public function render(): View
    {
        return view('components.page-heading');
    }
}
