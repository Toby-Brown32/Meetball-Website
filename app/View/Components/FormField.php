<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FormField extends Component
{
    /**
     * @param  string  $name  The input name, also used for its id and its validation error.
     * @param  string  $label  The text shown above the input.
     * @param  string  $type  The input type, for example text, date, number, email or password.
     * @param  string|int|null  $value  The value to show when the form has no old input.
     * @param  bool  $required  Whether the browser should require a value.
     * @param  int|null  $min  The lowest allowed number, for number inputs.
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $type = 'text',
        public string|int|null $value = null,
        public bool $required = false,
        public ?int $min = null,
    ) {}

    public function render(): View
    {
        return view('components.form-field');
    }
}
