<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The health endpoint is the one route that stays public, so it is the
     * honest smoke test now that / sits behind auth.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/up')->assertStatus(200);
    }
}
