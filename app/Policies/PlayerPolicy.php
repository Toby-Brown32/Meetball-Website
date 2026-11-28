<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class PlayerPolicy extends BasePolicy
{
    public function resetMissedGames(User $user): Response
    {
        return $this->allowAdministrators($user);
    }

    public function draw(User $user): Response
    {
        return $this->allowAdministrators($user);
    }
}
