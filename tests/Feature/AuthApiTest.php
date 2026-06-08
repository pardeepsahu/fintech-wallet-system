<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Auth Test',
            'email' => 'auth@test.com',
            'password' => 'P@ssword123',
            'password_confirmation' => 'P@ssword123',
        ], [
            'X-API-KEY' => config('services.api_security.key'),
        ]);

        $response->assertStatus(201);
    }
}
