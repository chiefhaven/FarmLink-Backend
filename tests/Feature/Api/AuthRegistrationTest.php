<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_registration_cannot_assign_a_privileged_role(): void
    {
        $response = $this->postJson(route('register.api'), [
            'name' => 'New Member',
            'email' => 'new-member@example.com',
            'password' => 'password123',
            'phoneNumber' => '1234567890',
            'role' => 'super-admin',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', [
            'email' => 'new-member@example.com',
            'role' => 'member',
        ]);
    }
}
