<?php

namespace App\View\Components;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

class EditableDate extends Component
{
    public string $value;

    public bool $isChanged;

    public bool $startsOpen;

    /**
     * @param  string  $name  The field name the chosen date is posted as.
     * @param  CarbonInterface|string  $date  The calendar date shown until it is changed.
     * @param  string|null  $form  The id of the form the field belongs to, when it sits outside that form.
     * @param  string  $style  A date-value style for the shown date.
     */
    public function __construct(
        public string $name,
        public CarbonInterface|string $date,
        public ?string $form = null,
        public string $style = 'weekday-long-month',
    ) {
        $defaultValue = Carbon::parse($date)->toDateString();
        $oldValue = old($name);
        $this->value = is_string($oldValue) && $oldValue !== '' ? $oldValue : $defaultValue;
        $this->isChanged = $this->value !== $defaultValue;

        $errors = session('errors');
        $this->startsOpen = $this->isChanged || ($errors instanceof ViewErrorBag && $errors->has($name));
    }

    public function render(): View
    {
        return view('components.editable-date');
    }
}
