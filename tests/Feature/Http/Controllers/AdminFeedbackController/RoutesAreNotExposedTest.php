<?php

namespace Tests\Feature\Http\Controllers\AdminFeedbackController;

use App\Models\Feedback;
use Tests\TestCase;

class RoutesAreNotExposedTest extends TestCase
{
    public function test_the_admin_feedback_index_is_not_routed_even_for_an_administrator(): void
    {
        $this->actingAsAdministrator();
        Feedback::create(['name' => 'Test User', 'email' => 'test@example.com', 'feedback' => 'Hello from the test suite']);

        $this->get('/admin/feedback')->assertNotFound();
    }

    public function test_a_single_admin_feedback_item_is_not_routed_even_for_an_administrator(): void
    {
        $this->actingAsAdministrator();
        $feedback = Feedback::create(['name' => 'Jane Doe', 'email' => 'jane@example.com', 'feedback' => 'Line one']);

        $this->get('/admin/feedback/'.$feedback->id)->assertNotFound();
    }

    public function test_the_public_feedback_form_is_not_routed(): void
    {
        $this->get('/feedback')->assertNotFound();
        $this->post('/feedback', ['feedback' => 'Hello'])->assertNotFound();

        $this->assertDatabaseCount('feedback', 0);
    }
}
