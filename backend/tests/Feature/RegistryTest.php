<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_registry_is_private_and_edits_are_visible_in_list(): void
    {
        $this->getJson('/api/sites')->assertUnauthorized();
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $input = ['name' => 'Test', 'url' => 'https://a.example.org', 'domain' => 'example.org', 'renew_on' => '2027-01-01'];
        $id = $this->postJson('/api/sites', $input)->assertCreated()->json('id');
        $this->postJson('/api/sites', $input)->assertUnprocessable();
        $this->patchJson("/api/sites/$id", ['name' => 'Changed'])->assertOk();
        $this->getJson('/api/sites?q=Changed')->assertJsonPath('data.0.id', $id);
        $this->postJson('/api/sites', ['url' => 'https://b.example.org', 'renew_on' => null] + $input)
            ->assertCreated()->assertJsonPath('domain.renew_on', '2027-01-01');
        $this->postJson('/api/logout')->assertOk();
        $this->getJson("/api/sites/$id")->assertUnauthorized();
    }

    public function test_demo_is_repeatable(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('sites', 20);
        $this->assertDatabaseCount('users', 0);
    }
}
