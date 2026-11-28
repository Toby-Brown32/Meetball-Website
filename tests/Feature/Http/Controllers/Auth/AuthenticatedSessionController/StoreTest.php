<?php

namespace Tests\Feature\Http\Controllers\Auth\AuthenticatedSessionController;

use App\Enums\RoleEnum;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_logs_an_admin_in_and_redirects_to_the_weekly_draw(): void
    {
        $admin = Admin::factory()->create();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.weekly_draw'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_it_redirects_to_the_intended_page_after_login(): void
    {
        $admin = Admin::factory()->create();

        $this->get(route('admin.players.index'))->assertRedirect();
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.players.index'));
    }

    public function test_it_rejects_a_wrong_password(): void
    {
        $admin = Admin::factory()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_it_rejects_an_unknown_email(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'nobody@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_it_requires_an_email_and_password(): void
    {
        $this->post(route('admin.login.store'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_it_requires_a_valid_email_format(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'not-an-email', 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_it_lets_a_non_admin_authenticate_but_blocks_admin_pages(): void
    {
        $user = User::factory()->create(['role' => RoleEnum::USER]);

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->get(route('admin.weekly_draw'))->assertForbidden();
    }
}
