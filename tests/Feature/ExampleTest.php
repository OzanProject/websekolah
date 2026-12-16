<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_login_page_renders_modern_ui_with_noindex_meta(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk Panel Admin')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
