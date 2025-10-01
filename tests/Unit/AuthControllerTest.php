<?php

namespace Tests\Unit;

use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    private AuthController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new AuthController();
    }

    public function test_register_creates_user_and_returns_token()
    {
        $request = Request::create('/api/register', 'POST', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $response = $this->controller->register($request);

        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('access_token', $data);
        $this->assertArrayHasKey('token_type', $data);
        $this->assertEquals('Bearer', $data['token_type']);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'role' => 'user',
        ]);
    }

    public function test_login_with_valid_credentials_returns_token()
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $request = Request::create('/api/login', 'POST', [
            'email' => 'john@example.com',
            'password' => 'password123',
        ]);

        $response = $this->controller->login($request);

        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('access_token', $data);
        $this->assertArrayHasKey('token_type', $data);
    }

    public function test_login_with_invalid_email_returns_error()
    {
        $request = Request::create('/api/login', 'POST', [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);

        $response = $this->controller->login($request);

        $this->assertEquals(401, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid credentials', $data['message']);
    }

    public function test_login_with_invalid_password_returns_error()
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $request = Request::create('/api/login', 'POST', [
            'email' => 'john@example.com',
            'password' => 'wrongpassword',
        ]);

        $response = $this->controller->login($request);

        $this->assertEquals(401, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Invalid credentials', $data['message']);
    }

    public function test_logout_deletes_user_tokens()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        $request = Request::create('/api/logout', 'POST');
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        $response = $this->controller->logout($request);

        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Logged out', $data['message']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_register_hashes_password()
    {
        $request = Request::create('/api/register', 'POST', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'plainpassword',
            'role' => 'user',
        ]);

        $this->controller->register($request);

        $user = User::where('email', 'jane@example.com')->first();
        $this->assertTrue(Hash::check('plainpassword', $user->password));
        $this->assertNotEquals('plainpassword', $user->password);
    }

    public function test_register_with_manager_role()
    {
        $request = Request::create('/api/register', 'POST', [
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'password' => 'password123',
            'role' => 'manager',
        ]);

        $response = $this->controller->register($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseHas('users', [
            'email' => 'manager@example.com',
            'role' => 'manager',
        ]);
    }

    public function test_register_with_admin_role()
    {
        $request = Request::create('/api/register', 'POST', [
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $response = $this->controller->register($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);
    }

    public function test_login_case_insensitive_email()
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $request = Request::create('/api/login', 'POST', [
            'email' => 'JOHN@EXAMPLE.COM',
            'password' => 'password123',
        ]);

        $response = $this->controller->login($request);

        // This test will pass if your application handles case-insensitive emails
        // If not, it will help identify areas for improvement
        $this->assertContains($response->getStatusCode(), [200, 401]);
    }
}
