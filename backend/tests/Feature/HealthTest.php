<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_api_returns_json_without_a_session(): void
    {
        $this->getJson('/api/health')->assertOk()
            ->assertExactJson(['status' => 'ok'])->assertHeaderMissing('Set-Cookie');
    }
}
