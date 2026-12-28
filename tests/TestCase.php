<?php

namespace Tests;

use App\Models\Book;
use App\Models\Borrows;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function admin(): User
    {
        return $this->userWithRole('admin');
    }

    protected function student(): User
    {
        return $this->userWithRole('student');
    }

    protected function borrow(User $user, Book $book): Borrows
    {
        $book->forceFill(['availability' => false])->save();

        return Borrows::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'borrow_date' => today(),
            'due_date' => today()->addDays(7),
        ]);
    }

    protected function reserve(User $user, Book $book, string $status = 'still', int $minutesAgo = 0): Reservation
    {
        return Reservation::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => $status,
            'reservation_date' => now()->subMinutes($minutesAgo),
        ]);
    }

    /** Send one of the buttons of the book page: borrow, returnbook, reserve or purchies. */
    protected function press(User $user, string $button, Book $book, array $extra = [])
    {
        return $this->actingAs($user)->post('/browse', $extra + [
            'submit' => $button,
            'user_id' => encrypt($user->id),
            'book_id' => encrypt($book->id),
            'borrow_date' => today()->toDateString(),
        ]);
    }

    protected function picture(string $name = 'photo.png', int $extraBytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png.str_repeat("\0", $extraBytes));
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['role_name' => $role]));

        return $user;
    }
}
