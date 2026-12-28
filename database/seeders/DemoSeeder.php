<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Borrows;
use App\Models\Purchase;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    /** Title, author, category, price and cover. All of them are invented. */
    private const BOOKS = [
        ['Old Maps', 'Nour Khaled', 'History', 25, 'old-maps'],
        ['Small Machines', 'Karim Samy', 'Science', 30, 'small-machines'],
        ['Desert Light', 'Mariam Tarek', 'Stories', null, 'desert-light'],
        ['Numbers at Play', 'Adam Sherif', 'Science', 18, 'numbers-at-play'],
        ['Nile Stories', 'Hana Adel', 'Stories', 15, 'nile-stories'],
        ['A Quiet Garden', 'Laila Hassan', 'Nature', 12, 'quiet-garden'],
        ['The Night Sky', 'Omar Nabil', 'Science', 22, 'night-sky'],
        ['First Algorithms', 'Youssef Magdy', 'Computers', 40, 'first-algorithms'],
        ['Clean Tables', 'Salma Fathy', 'Computers', 35, 'clean-tables'],
    ];

    public function run(): void
    {
        if (Book::exists()) {
            return;
        }

        $this->user('Admin', 'admin@example.com', 'admin');
        $this->user('Student', 'student@example.com', 'student');
        $mona = $this->user('Mona', 'mona@example.com', 'student');
        $ali = $this->user('Ali', 'ali@example.com', 'student');

        $pdf = 'books/sample.pdf';
        Storage::disk('local')->put($pdf, file_get_contents(__DIR__.'/files/sample.pdf'));

        $books = [];
        foreach (self::BOOKS as $i => [$title, $author, $category, $price, $cover]) {
            $book = new Book([
                'title' => $title,
                'author' => $author,
                'category' => $category,
                'availability' => true,
                'purchase_price' => $price,
                'pdf_url' => $pdf,
                'photo' => file_get_contents(__DIR__."/files/covers/{$cover}.png"),
            ]);
            $book->created_at = now()->subDays(count(self::BOOKS) - $i);
            $book->save();
            $books[$title] = $book;
        }

        $this->borrow($mona, $books['Nile Stories'], 40, true);
        $this->borrow($ali, $books['Nile Stories'], 30, true);
        $this->borrow($mona, $books['The Night Sky'], 20, true);
        $this->borrow($ali, $books['Desert Light'], 2, false);

        $purchase = new Purchase(['user_id' => $mona->id, 'book_id' => $books['Old Maps']->id]);
        $purchase->purchase_date = now()->subDays(5);
        $purchase->save();
        $books['Old Maps']->update(['availability' => false]);

        Reservation::create([
            'user_id' => $mona->id,
            'book_id' => $books['Desert Light']->id,
            'status' => 'still',
            'reservation_date' => now()->subDay(),
        ]);
    }

    private function user(string $name, string $email, string $role): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);
        $user->roles()->syncWithoutDetaching(Role::where('role_name', $role)->sole());

        return $user;
    }

    private function borrow(User $user, Book $book, int $daysAgo, bool $returned): void
    {
        Borrows::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'borrow_date' => today()->subDays($daysAgo),
            'due_date' => today()->subDays($daysAgo - 7),
            'returned_at' => $returned ? today()->subDays($daysAgo - 5) : null,
        ]);
        $book->update(['availability' => $returned]);
    }
}
