<?php

namespace Tests\Feature\Http\Controllers\Auth\AuthenticatedSessionController;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CreateTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_shows_the_login_page_at_the_admin_login_route(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Admin Sign In');
    }

    public function test_it_shows_the_login_page_at_the_named_login_route(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login');
    }
}
