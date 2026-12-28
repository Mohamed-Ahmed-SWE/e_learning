<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private array $book = ['title' => 'New', 'author' => 'A', 'category' => 'C', 'availability' => 1];

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('book.pdf', "%PDF-1.4\n%%EOF");
    }

    public function test_admin_adds_a_book_without_a_price(): void
    {
        $this->actingAs($this->admin())->post('/books', $this->book)->assertRedirect('/books');

        $this->assertNull(Book::sole()->purchase_price);
    }

    public function test_admin_changes_the_cover(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->admin())->get('/books')->assertSee('name="photo"', false)->assertDontSee('book-photo');
        $this->actingAs($this->admin())->put("/books/{$book->id}", $this->book + ['photo' => $this->picture()]);

        $this->assertSame($this->picture()->getContent(), $book->fresh()->photo);
    }

    public function test_the_edit_form_keeps_a_borrowed_book_unavailable(): void
    {
        Book::factory()->create(['availability' => false]);

        $this->actingAs($this->admin())->get('/books')
            ->assertSeeInOrder(['<option value="0"', 'selected', 'Not Available'], false);
    }

    public function test_wrong_files_are_refused(): void
    {
        $text = UploadedFile::fake()->createWithContent('file.txt', 'text');

        $this->actingAs($this->admin())
            ->post('/books', $this->book + ['photo' => $text, 'pdf_url' => $text])
            ->assertSessionHasErrors(['photo', 'pdf_url']);
    }

    public function test_admin_deletes_a_book(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->admin())->post("/books/{$book->id}");

        $this->assertModelMissing($book);
    }

    public function test_only_the_borrower_the_buyer_and_the_admin_read_the_pdf(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $this->actingAs($admin)->post('/books', $this->book + ['pdf_url' => $this->pdf(), 'purchase_price' => 5]);
        $book = Book::sole();
        $reader = $this->student();
        $other = $this->student();
        $borrow = $this->borrow($reader, $book);

        foreach ([$admin, $reader] as $user) {
            $this->actingAs($user)->get("/pdf/{$book->id}")->assertOk()->assertSee("/pdf/{$book->id}/file");
            $this->actingAs($user)->get("/pdf/{$book->id}/file")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        $this->actingAs($other)->get("/pdf/{$book->id}")->assertForbidden();
        $this->actingAs($other)->get("/pdf/{$book->id}/file")->assertForbidden();

        $borrow->update(['returned_at' => now()]);
        $this->actingAs($reader)->get("/pdf/{$book->id}/file")->assertForbidden();

        $book->update(['availability' => true]);
        $this->press($reader, 'purchies', $book);
        $this->actingAs($reader)->get("/pdf/{$book->id}/file")->assertOk();
    }
}
