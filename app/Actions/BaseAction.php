<?php

namespace App\Actions;

use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

abstract class BaseAction
{
    use AsFake;
    use AsObject;
}
