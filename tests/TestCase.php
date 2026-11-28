<?php

namespace Tests;

use App\Models\Admin;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function actingAsAdministrator(): Admin
    {
        $administrator = Admin::factory()->create();

        $this->actingAs($administrator, 'admin');

        return $administrator;
    }
}
