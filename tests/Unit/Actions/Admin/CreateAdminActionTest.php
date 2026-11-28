<?php

namespace Tests\Unit\Actions\Admin;

use App\Actions\Admin\CreateAdminAction;
use App\Enums\RoleEnum;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminActionTest extends TestCase
{
    public function test_it_saves_an_admin_with_the_admin_role_and_a_hashed_password(): void
    {
        $admin = CreateAdminAction::run(name: 'Alex Admin', email: 'alex@example.com', password: 'a-long-secret-1');

        $saved = Admin::sole();
        $this->assertTrue($saved->is($admin));
        $this->assertSame(['Alex Admin', 'alex@example.com', RoleEnum::ADMIN->value], [$saved->name, $saved->email, $saved->role]);
        $this->assertNotSame('a-long-secret-1', $saved->password);
        $this->assertTrue(Hash::check('a-long-secret-1', $saved->password));
    }
}
