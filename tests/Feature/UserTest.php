<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adds_edits_and_deletes_a_user(): void
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['role_name' => 'student']);
        $data = ['name' => 'Mona', 'email' => 'mona@example.com', 'password' => 'password', 'role' => [$role->id]];

        $this->actingAs($admin)->post('/user', $data)->assertRedirect('/user');
        $user = User::where('email', 'mona@example.com')->sole();
        $this->assertTrue($user->hasRole('student'));

        $this->actingAs($admin)->put("/user/{$user->id}", ['name' => 'Mona A', 'password' => ''] + $data);
        $this->assertSame('Mona A', $user->fresh()->name);
        $this->assertSame($user->password, $user->fresh()->password);

        $this->actingAs($admin)->delete("/user/{$user->id}");
        $this->assertModelMissing($user);
    }

    public function test_admin_cannot_delete_their_own_account_from_the_users_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->delete("/user/{$admin->id}")->assertSessionHas('error');

        $this->assertModelExists($admin);
    }

    public function test_a_used_name_is_refused(): void
    {
        $admin = $this->admin();
        $other = $this->student();
        $data = ['name' => $other->name, 'email' => 'new@example.com', 'password' => 'password', 'role' => [1]];

        $this->actingAs($admin)->post('/user', $data)->assertSessionHasErrors('name');
        $this->actingAs($admin)->put("/user/{$admin->id}", $data)->assertSessionHasErrors('name');
        $this->actingAs($admin)->patch('/profile', $data)->assertSessionHasErrors('name');
    }

    public function test_one_command_fills_the_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'admin@example.com')->sole()->hasRole('admin'));
        $this->assertTrue(User::where('email', 'student@example.com')->sole()->hasRole('student'));
        $this->get('/')->assertOk();
    }
}
