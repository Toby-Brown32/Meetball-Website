<?php

namespace Tests\Feature\Policies;

use App\Enums\RoleEnum;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\User;
use Tests\TestCase;

class AdminAreaAccessTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    private function adminRoutes(): array
    {
        $player = Player::factory()->create();
        $match = FootballMatch::factory()->create();

        return [
            'admin redirect' => ['GET', url('/admin')],
            'players index' => ['GET', route('admin.players.index')],
            'players create' => ['GET', route('admin.players.create')],
            'players store' => ['POST', route('admin.players.store')],
            'players reset missed' => ['POST', route('admin.players.reset_missed')],
            'players edit' => ['GET', route('admin.players.edit', $player)],
            'players update' => ['PUT', route('admin.players.update', $player)],
            'players destroy' => ['DELETE', route('admin.players.destroy', $player)],
            'matches index' => ['GET', route('admin.matches.index')],
            'matches edit' => ['GET', route('admin.matches.edit', $match)],
            'matches update' => ['PUT', route('admin.matches.update', $match)],
            'matches destroy' => ['DELETE', route('admin.matches.destroy', $match)],
            'weekly draw show' => ['GET', route('admin.weekly_draw')],
            'weekly draw draw' => ['POST', route('admin.weekly_draw')],
            'stats inputter show' => ['GET', route('admin.stats_inputter')],
            'stats inputter store' => ['POST', route('admin.stats_inputter.store')],
            'legacy add players show' => ['GET', route('admin.add_players')],
            'legacy add players store' => ['POST', route('admin.add_players.store')],
            'new season show' => ['GET', route('admin.new_season')],
            'new season create' => ['POST', route('admin.new_season.create')],
            'match played show' => ['GET', route('admin.match_played')],
            'match played store' => ['POST', route('admin.match_played.store')],
        ];
    }

    public function test_it_redirects_guests_to_the_login_page_for_every_admin_route(): void
    {
        foreach ($this->adminRoutes() as $name => [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('login'), "Guest was not redirected for: {$name}");
        }
    }

    public function test_it_forbids_a_logged_in_non_admin_on_every_admin_route(): void
    {
        $this->actingAs(User::factory()->create(['role' => RoleEnum::USER->value]));

        foreach ($this->adminRoutes() as $name => [$method, $url]) {
            $this->call($method, $url)->assertForbidden("Non-admin was not forbidden for: {$name}");
        }
    }

    public function test_it_forbids_an_account_with_no_role(): void
    {
        $account = User::factory()->create();
        User::query()->whereKey($account->id)->update(['role' => '']);
        $this->actingAs($account->fresh());

        $this->get(route('admin.weekly_draw'))->assertForbidden();
    }

    public function test_it_lets_an_administrator_through_on_every_admin_route(): void
    {
        $this->actingAsAdministrator();

        foreach ($this->adminRoutes() as $name => [$method, $url]) {
            $response = $this->call($method, $url);

            $this->assertNotSame(403, $response->getStatusCode(), "Administrator was forbidden for: {$name}");
            $this->assertNotSame(route('login'), $response->headers->get('Location'), "Administrator was sent to login for: {$name}");
        }
    }

    public function test_it_redirects_the_admin_root_to_the_weekly_draw(): void
    {
        $this->actingAsAdministrator();

        $this->get('/admin')->assertRedirect(route('admin.weekly_draw'));
    }

    public function test_an_administrator_can_log_in_through_the_form_and_reach_admin_pages(): void
    {
        $administrator = User::factory()->admin()->create();

        $this->post(route('admin.login.store'), ['email' => $administrator->email, 'password' => 'password'])
            ->assertRedirect(route('admin.weekly_draw'));

        $this->get(route('admin.weekly_draw'))->assertOk();
        $this->get(route('admin.players.index'))->assertOk();
    }

    public function test_a_logged_out_administrator_is_sent_back_to_the_login_page(): void
    {
        $administrator = User::factory()->admin()->create();
        $this->post(route('admin.login.store'), ['email' => $administrator->email, 'password' => 'password']);

        $this->post(route('admin.logout'));

        $this->get(route('admin.weekly_draw'))->assertRedirect(route('login'));
    }

    public function test_a_non_admin_who_logs_in_through_the_form_is_forbidden_from_admin_pages(): void
    {
        $account = User::factory()->create(['role' => RoleEnum::USER->value]);
        $this->post(route('admin.login.store'), ['email' => $account->email, 'password' => 'password']);

        $this->get(route('admin.weekly_draw'))->assertForbidden();
    }
}
