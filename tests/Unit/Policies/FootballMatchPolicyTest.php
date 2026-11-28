<?php

namespace Tests\Unit\Policies;

use App\Models\FootballMatch;
use App\Models\User;
use App\Policies\FootballMatchPolicy;
use Tests\TestCase;

class FootballMatchPolicyTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function abilities(): array
    {
        return ['viewAny', 'create', 'update', 'delete', 'inputStats'];
    }

    public function test_it_allows_an_administrator_every_ability(): void
    {
        $administrator = User::factory()->admin()->create();

        foreach ($this->abilities() as $ability) {
            $this->assertTrue((new FootballMatchPolicy)->$ability($administrator)->allowed(), "Administrator denied: {$ability}");
        }
    }

    public function test_it_denies_a_regular_user_every_ability_with_a_403_and_the_unauthorized_message(): void
    {
        $user = User::factory()->create();

        foreach ($this->abilities() as $ability) {
            $response = (new FootballMatchPolicy)->$ability($user);

            $this->assertTrue($response->denied(), "Regular user allowed: {$ability}");
            $this->assertSame([403, 'Unauthorized.'], [$response->status(), $response->message()]);
        }
    }

    public function test_it_denies_an_account_whose_role_is_not_a_known_role(): void
    {
        $account = User::factory()->create();
        User::query()->whereKey($account->id)->update(['role' => '']);

        foreach ($this->abilities() as $ability) {
            $this->assertTrue((new FootballMatchPolicy)->$ability($account->fresh())->denied(), "Role-less account allowed: {$ability}");
        }
    }

    public function test_laravel_resolves_this_policy_for_the_model(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->assertTrue(\Illuminate\Support\Facades\Gate::allows('delete', FootballMatch::class));
    }
}
