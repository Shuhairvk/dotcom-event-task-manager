<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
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

    public function test_register_and_login_pages_load(): void
    {
        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_user_can_register_and_is_logged_in_automatically(): void
    {
        $this->post('/register', $this->validData())->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ali@example.com', 'phone' => '0501234567']);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->post('/register', $this->validData());

        $user = User::where('email', 'ali@example.com')->first();

        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_phone_is_optional(): void
    {
        $this->post('/register', $this->validData(['phone' => '']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'ali@example.com', 'phone' => null]);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'name missing' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 101)], 'name'],
            'email invalid' => [['email' => 'abc'], 'email'],
            'password too short' => [['password' => '1234567', 'password_confirmation' => '1234567'], 'password'],
            'password not confirmed' => [['password_confirmation' => 'different'], 'password'],
            'phone not a UAE number' => [['phone' => '0612345678'], 'phone'],
            'phone too short' => [['phone' => '05123'], 'phone'],
            'phone with a letter' => [['phone' => '050123456a'], 'phone'],
        ];
    }

    #[DataProvider('invalidRegistrations')]
    public function test_registration_validation(array $overrides, string $field): void
    {
        $this->post('/register', $this->validData($overrides))->assertSessionHasErrors($field);

        $this->assertGuest();
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'ali@example.com']);

        $this->post('/register', $this->validData())->assertSessionHasErrors('email');
    }

    public function test_failed_registration_keeps_the_old_input(): void
    {
        $this->post('/register', $this->validData(['phone' => '0612345678']))
            ->assertSessionHasErrors('phone')
            ->assertSessionHasInput('name', 'Ali Tester')
            ->assertSessionHasInput('email', 'ali@example.com');
    }

    public function test_user_can_login(): void
    {
        User::factory()->create(['email' => 'ali@example.com']); // factory password is "password"

        $this->post('/login', ['email' => 'ali@example.com', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_wrong_password_shows_an_error_and_keeps_the_email(): void
    {
        User::factory()->create(['email' => 'ali@example.com']);

        $this->from('/login')
            ->post('/login', ['email' => 'ali@example.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'ali@example.com');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public static function protectedUrls(): array
    {
        return [['/dashboard'], ['/projects'], ['/projects/create'], ['/my-tasks'], ['/tags']];
    }

    #[DataProvider('protectedUrls')]
    public function test_guests_are_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    public function test_logged_in_user_cannot_open_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }
}