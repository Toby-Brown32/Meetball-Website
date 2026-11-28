<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class FootballMatchPolicy extends BasePolicy
{
    public function inputStats(User $user): Response
    {
        return $this->allowAdministrators($user);
    }
}
