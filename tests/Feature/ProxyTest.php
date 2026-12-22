<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_https_detected_behind_docker_proxy(): void
    {
        $this->get('/masuk', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'hysses.koperasisks.com'])
            ->assertOk();
        $this->assertTrue(request()->isSecure());
    }
}
