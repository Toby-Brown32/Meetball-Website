<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FormSelect extends Component
{
    /**
     * @param  string  $name  The select name, also used for its id and its validation error.
     * @param  string  $label  The text shown above the select.
     * @param  bool  $required  Whether the browser should require a choice.
     */
    public function __construct(
        public string $name,
        public string $label,
        public bool $required = false,
    ) {}

    public function render(): View
    {
        return view('components.form-select');
    }
}
