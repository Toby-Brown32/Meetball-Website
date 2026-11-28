<?php

namespace App\Actions\Admin;

use App\Actions\BaseAction;
use App\Enums\RoleEnum;
use App\Models\User;

class CreateAdminAction extends BaseAction
{
    public function handle(string $name, string $email, string $password): User
    {
        $admin = new User;
        $admin->name = $name;
        $admin->email = $email;
        $admin->password = $password;
        $admin->role = RoleEnum::ADMIN;
        $admin->save();

        return $admin;
    }
}
