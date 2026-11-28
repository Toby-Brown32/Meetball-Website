<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Flash extends Component
{
    public ?string $success;

    public ?string $error;

    public function __construct()
    {
        $this->success = session('success');
        $this->error = session('error');
    }

    public function render(): View
    {
        return view('components.flash');
    }
}
