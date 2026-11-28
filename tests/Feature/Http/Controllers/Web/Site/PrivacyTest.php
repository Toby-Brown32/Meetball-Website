<?php

namespace Tests\Feature\Http\Controllers\Web\Site;

use Tests\TestCase;

class PrivacyTest extends TestCase
{
    public function test_a_guest_can_read_the_privacy_policy(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertViewIs('privacy')
            ->assertSeeText('Privacy Policy')
            ->assertSeeText('Your rights')
            ->assertSeeText('Information Commissioner');
    }

    public function test_the_footer_links_to_the_privacy_policy_on_every_public_page(): void
    {
        $this->get(route('dashboard'))->assertSee('href="'.route('privacy').'"', false);
        $this->get(route('matches.index'))->assertSee('href="'.route('privacy').'"', false);
    }

    public function test_the_policy_does_not_print_the_organisers_email_in_plain_text(): void
    {
        $this->get(route('privacy'))->assertDontSee('andy@3dfd.com');
    }
}
