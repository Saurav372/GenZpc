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
        $response = $this->get('https://genzpc.com/');

        $response->assertOk()->assertSee('Shop components')->assertSee('BUILT FOR')->assertSee('GENZPC.')->assertSee('/home/tower.png')->assertDontSee('Laravel');
    }
}
