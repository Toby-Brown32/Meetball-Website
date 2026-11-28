<?php

namespace App\View\Components;

use App\Enums\TeamsEnum;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TeamTag extends Component
{
    public string $classes;

    public string $label;

    public bool $showLabel;

    /**
     * @param  string|null  $team  The team name as stored on the match, for example "Salmons".
     * @param  string  $variant  "fill" for a coloured pill, "text" for coloured text, "dot" for a small colour dot.
     */
    public function __construct(?string $team, string $variant = 'fill')
    {
        $enum = TeamsEnum::tryFrom((string) $team);

        $this->label = $team ?? 'Unknown';
        $this->showLabel = $variant !== 'dot';
        $this->classes = match ($variant) {
            'text' => $enum?->textClasses() ?? 'text-white/70',
            'dot' => $enum?->dotClasses() ?? 'bg-white/40',
            default => $enum?->fillClasses() ?? 'bg-white/20 text-white',
        };
    }

    public function render(): View
    {
        return view('components.team-tag');
    }
}
