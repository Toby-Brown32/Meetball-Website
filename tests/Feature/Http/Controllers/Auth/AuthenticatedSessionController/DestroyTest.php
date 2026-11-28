<?php

namespace Tests\Feature\Http\Controllers\Auth\AuthenticatedSessionController;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_logs_the_admin_out_and_redirects_home(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.logout'))->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_it_redirects_home_when_already_a_guest(): void
    {
        $this->post(route('admin.logout'))->assertRedirect('/');

        $this->assertGuest();
    }
}
