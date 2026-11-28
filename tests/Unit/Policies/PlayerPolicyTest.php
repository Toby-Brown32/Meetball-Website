<?php

namespace Tests\Unit\Policies;

use App\Models\Player;
use App\Models\User;
use App\Policies\PlayerPolicy;
use Tests\TestCase;

class PlayerPolicyTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function abilities(): array
    {
        return ['viewAny', 'create', 'update', 'delete', 'resetMissedGames', 'draw'];
    }

    public function test_it_allows_an_administrator_every_ability(): void
    {
        $administrator = User::factory()->admin()->create();

        foreach ($this->abilities() as $ability) {
            $this->assertTrue((new PlayerPolicy)->$ability($administrator)->allowed(), "Administrator denied: {$ability}");
        }
    }

    public function test_it_denies_a_regular_user_every_ability_with_a_403_and_the_unauthorized_message(): void
    {
        $user = User::factory()->create();

        foreach ($this->abilities() as $ability) {
            $response = (new PlayerPolicy)->$ability($user);

            $this->assertTrue($response->denied(), "Regular user allowed: {$ability}");
            $this->assertSame([403, 'Unauthorized.'], [$response->status(), $response->message()]);
        }
    }

    public function test_it_denies_an_account_whose_role_is_not_a_known_role(): void
    {
        $account = User::factory()->create();
        User::query()->whereKey($account->id)->update(['role' => '']);

        foreach ($this->abilities() as $ability) {
            $this->assertTrue((new PlayerPolicy)->$ability($account->fresh())->denied(), "Role-less account allowed: {$ability}");
        }
    }

    public function test_laravel_resolves_this_policy_for_the_model(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->assertTrue(\Illuminate\Support\Facades\Gate::allows('delete', Player::class));
    }
}
