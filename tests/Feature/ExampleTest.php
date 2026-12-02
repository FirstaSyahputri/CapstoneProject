<?php
namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_redirects_to_recruiter_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('recruiter.dashboard'));
    }
}
