<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_user_can_register_and_receives_jwt(): void
    {
        $r = $this->postJson('/api/v1/auth/register', [
            'company_name' => 'TestCo',
            'name'         => 'Test User',
            'email'        => 't' . uniqid() . '@test.in',
            'password'     => 'Secret#12345',
            'mobile'       => '+919999999999',
        ]);
        $r->assertStatus(201)
          ->assertJsonStructure(['tenant', 'user', 'tokens' => ['access_token', 'refresh_token']]);
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $email = 't' . uniqid() . '@test.in';
        $this->postJson('/api/v1/auth/register', [
            'company_name' => 'TestCo','name' => 'X','email' => $email,
            'password' => 'Secret#12345','mobile' => '+919900112233',
        ]);
        $r = $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'wrong']);
        $r->assertStatus(422);
    }

    public function test_protected_routes_reject_missing_token(): void
    {
        $this->getJson('/api/v1/dashboard')->assertStatus(401);
    }
}
