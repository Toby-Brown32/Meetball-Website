<?php

namespace Tests\Feature\Console\Commands;

use App\Actions\Admin\CreateAdminAction;
use App\Enums\RoleEnum;
use App\Models\Admin;
use App\Models\User;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    public function test_it_creates_an_admin_from_options_and_hidden_password_prompts_who_can_then_log_in(): void
    {
        $this->artisan('admin:create', ['--name' => 'Alex Admin', '--email' => 'alex@example.com'])
            ->expectsQuestion('Password', 'a-long-secret-1')
            ->expectsQuestion('Confirm password', 'a-long-secret-1')
            ->expectsOutputToContain('alex@example.com created')
            ->assertSuccessful();

        $admin = Admin::sole();
        $this->assertSame(['Alex Admin', RoleEnum::ADMIN->value], [$admin->name, $admin->role]);

        $this->post(route('admin.login.store'), ['email' => 'alex@example.com', 'password' => 'a-long-secret-1'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get(route('admin.weekly_draw'))->assertOk();
    }

    public function test_it_asks_for_the_name_and_email_when_they_are_not_given(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Sam Admin')
            ->expectsQuestion('Email', 'sam@example.com')
            ->expectsQuestion('Password', 'a-long-secret-1')
            ->expectsQuestion('Confirm password', 'a-long-secret-1')
            ->assertSuccessful();

        $this->assertSame('sam@example.com', Admin::sole()->email);
    }

    public function test_it_creates_the_admin_with_the_create_admin_action(): void
    {
        CreateAdminAction::shouldRun()
            ->once()
            ->with('Alex Admin', 'alex@example.com', 'a-long-secret-1')
            ->andReturn(new Admin);

        $this->artisan('admin:create', ['--name' => 'Alex Admin', '--email' => 'alex@example.com'])
            ->expectsQuestion('Password', 'a-long-secret-1')
            ->expectsQuestion('Confirm password', 'a-long-secret-1')
            ->assertSuccessful();
    }

    public function test_it_creates_nothing_and_fails_when_the_confirmation_does_not_match(): void
    {
        $this->artisan('admin:create', ['--name' => 'Alex Admin', '--email' => 'alex@example.com'])
            ->expectsQuestion('Password', 'a-long-secret-1')
            ->expectsQuestion('Confirm password', 'different')
            ->assertFailed();

        $this->assertSame(0, Admin::count());
    }

    public function test_it_creates_nothing_and_fails_for_a_weak_password(): void
    {
        $this->artisan('admin:create', ['--name' => 'Alex Admin', '--email' => 'alex@example.com'])
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        $this->assertSame(0, Admin::count());
    }

    public function test_it_creates_nothing_and_fails_for_a_malformed_uppercase_or_taken_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        foreach (['not-an-email', 'Upper@Example.com', 'taken@example.com'] as $email) {
            $this->artisan('admin:create', ['--name' => 'Alex Admin', '--email' => $email])
                ->expectsQuestion('Password', 'a-long-secret-1')
                ->expectsQuestion('Confirm password', 'a-long-secret-1')
                ->assertFailed();
        }

        $this->assertSame(1, User::count());
    }
}
