<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

abstract class BasePolicy
{
    public function viewAny(User $user): Response
    {
        return $this->allowAdministrators($user);
    }

    public function create(User $user): Response
    {
        return $this->allowAdministrators($user);
    }

    public function update(User $user): Response
    {
        return $this->allowAdministrators($user);
    }

    public function delete(User $user): Response
    {
        return $this->allowAdministrators($user);
    }

    protected function allowAdministrators(User $user): Response
    {
        return $user->isAdmin() ? Response::allow() : Response::denyWithStatus(403, 'Unauthorized.');
    }
}
