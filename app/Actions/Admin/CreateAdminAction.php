<?php

namespace App\Actions\Admin;

use App\Actions\BaseAction;
use App\Enums\RoleEnum;
use App\Models\Admin;

class CreateAdminAction extends BaseAction
{
    public function handle(string $name, string $email, string $password): Admin
    {
        $admin = new Admin;
        $admin->name = $name;
        $admin->email = $email;
        $admin->password = $password;
        $admin->role = RoleEnum::ADMIN->value;
        $admin->save();

        return $admin;
    }
}
