<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function actingAsAdministrator(): User
    {
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator);

        return $administrator;
    }
}
