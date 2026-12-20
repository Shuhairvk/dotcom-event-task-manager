<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ali Tester',
            'email' => 'ali@example.com',
            'phone' => '0501234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_user_can_register_and_gets_a_token(): void
    {
        $this->postJson('/api/v1/register', $this->validData())
            ->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'phone'], 'token'])
            ->assertJsonPath('user.email', 'ali@example.com');

        $this->assertDatabaseHas('users', ['email' => 'ali@example.com']);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_api_registration_stores_a_hashed_password(): void
    {
        $this->postJson('/api/v1/register', $this->validData());

        $user = User::where('email', 'ali@example.com')->first();

        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public static function invalidRegistrations(): array
    {
        return [
            'name missing' => [['name' => ''], 'name'],
            'email invalid' => [['email' => 'abc'], 'email'],
            'password too short' => [['password' => '1234567', 'password_confirmation' => '1234567'], 'password'],
            'password not confirmed' => [['password_confirmation' => 'different'], 'password'],
            'phone not a UAE number' => [['phone' => '0612345678'], 'phone'],
        ];
    }

    #[DataProvider('invalidRegistrations')]
    public function test_api_registration_validation_returns_422(array $overrides, string $field): void
    {
        $this->postJson('/api/v1/register', $this->validData($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_returns_422(): void
    {
        User::factory()->create(['email' => 'ali@example.com']);

        $this->postJson('/api/v1/register', $this->validData())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_user_can_login_and_use_the_token(): void
    {
        User::factory()->create(['email' => 'ali@example.com']); // factory password is "password"

        $response = $this->postJson('/api/v1/login', ['email' => 'ali@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'phone'], 'token']);

        $this->withToken($response->json('token'))
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'ali@example.com');
    }

    public function test_wrong_credentials_return_422_and_no_token(): void
    {
        User::factory()->create(['email' => 'ali@example.com']);

        $this->postJson('/api/v1/login', ['email' => 'ali@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'password'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_returns_the_logged_in_user(): void
    {
        $user = User::factory()->create(['name' => 'Ali Tester']);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.name', 'Ali Tester');
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // forget the cached user so the next request is checked again
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public static function protectedUrls(): array
    {
        return [
            ['/api/v1/me'],
            ['/api/v1/dashboard'],
            ['/api/v1/projects'],
            ['/api/v1/my-tasks'],
            ['/api/v1/tags'],
            ['/api/v1/users'],
        ];
    }

    #[DataProvider('protectedUrls')]
    public function test_endpoints_return_401_json_without_a_token(string $url): void
    {
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_api_errors_are_json_even_without_an_accept_header(): void
    {
        $this->get('/api/v1/projects')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }
}