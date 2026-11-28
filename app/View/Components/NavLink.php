<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NavLink extends Component
{
    public string $classes;

    /**
     * @param  string  $href  The link target.
     * @param  string  $pattern  The route name pattern that marks the link as active, for example "matches.*".
     * @param  bool  $mobile  Whether to use the mobile menu styling.
     */
    public function __construct(public string $href, string $pattern, bool $mobile = false)
    {
        $base = $mobile
            ? 'block w-full rounded-lg px-3 py-2 text-sm font-medium transition-colors'
            : 'inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors';
        $active = 'bg-[#50482D]/15 text-[#3F3923] ring-1 ring-[#50482D]/20';
        $inactive = 'text-[#50482D] hover:bg-[#50482D]/10 hover:text-[#3F3923]';

        $this->classes = $base.' '.(request()->routeIs($pattern) ? $active : $inactive);
    }

    public function render(): View
    {
        return view('components.nav-link');
    }
}
