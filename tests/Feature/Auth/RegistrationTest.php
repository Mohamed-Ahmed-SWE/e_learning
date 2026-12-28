<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    private function register(array $changes = [])
    {
        return $this->post('/register', $changes + [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    public function test_new_users_can_register_as_students(): void
    {
        $this->register(['photo' => $this->picture()])->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticated();
        $user = User::sole();
        $this->assertTrue($user->hasRole('student'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertSame($this->picture()->getContent(), $user->photo);
    }

    public function test_an_account_needs_a_password(): void
    {
        $this->register(['password' => '', 'password_confirmation' => ''])->assertSessionHasErrors('password');
        $this->register(['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->register(['password_confirmation' => 'different'])->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_used_name_or_email_is_refused(): void
    {
        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        $this->register()->assertSessionHasErrors(['name', 'email']);
    }
}
