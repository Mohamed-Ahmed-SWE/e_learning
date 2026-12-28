<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_photo_can_be_changed_and_deleted(): void
    {
        $user = $this->student();
        $data = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->patch('/profile', $data + ['photo' => $this->picture()])->assertSessionHasNoErrors();
        $this->assertSame($this->picture()->getContent(), $user->fresh()->photo);

        $this->actingAs($user)->get('/profile')->assertSee('id="photo-form"', false);
        $this->actingAs($user)->patch('/profile', $data + ['delete_photo' => '1']);
        $this->assertNull($user->fresh()->photo);
    }

    public function test_photo_type_and_size_are_checked(): void
    {
        $user = $this->student();
        $data = ['name' => $user->name, 'email' => $user->email];
        $page = UploadedFile::fake()->createWithContent('photo.html', '<script>alert(1)</script>');

        $this->actingAs($user)->patch('/profile', $data + ['photo' => $page])->assertSessionHasErrors('photo');
        $this->actingAs($user)->patch('/profile', $data + ['photo' => $this->picture('big.png', 3 * 1024 * 1024)])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->photo);
    }

    public function test_user_with_a_photo_can_delete_their_account(): void
    {
        $user = $this->student();
        $user->forceFill(['photo' => $this->picture()->getContent()])->save();

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertNull($user->fresh());
    }
}
