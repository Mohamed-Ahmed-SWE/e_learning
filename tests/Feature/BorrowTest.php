<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrows;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_borrows_and_the_admin_returns_the_book(): void
    {
        $student = $this->student();
        $book = Book::factory()->create();

        $this->press($student, 'borrow', $book)->assertSessionHas('success');
        $this->assertFalse((bool) $book->fresh()->availability);
        $this->assertSame(today()->addDays(7)->toDateString(), substr(Borrows::sole()->due_date, 0, 10));

        $admin = $this->admin();
        $this->actingAs($admin)->get("/browse/{$book->id}")->assertSee('Return');
        $this->press($admin, 'returnbook', $book)->assertSessionHas('success');

        $this->assertNotNull(Borrows::sole()->returned_at);
        $this->assertTrue((bool) $book->fresh()->availability);
        $this->actingAs($admin)->get("/browse/{$book->id}")->assertDontSee('returnbook');
    }

    public function test_a_borrowed_book_cannot_be_borrowed_again(): void
    {
        $book = Book::factory()->create();
        $this->borrow($this->student(), $book);

        $this->press($this->student(), 'borrow', $book)->assertSessionHasErrors();

        $this->assertDatabaseCount('borrows', 1);
    }

    public function test_borrowing_ends_the_reservation_so_the_next_student_can_borrow(): void
    {
        $first = $this->student();
        $next = $this->student();
        $book = Book::factory()->create();
        $reservation = $this->reserve($first, $book);

        $this->press($first, 'borrow', $book);
        $this->assertSame('done', $reservation->fresh()->status);

        $this->press($this->admin(), 'returnbook', $book);
        $this->actingAs($next)->get("/browse/{$book->id}")->assertSee('value="borrow"', false);
        $this->press($next, 'borrow', $book);

        $this->assertSame(2, Borrows::count());
    }

    public function test_an_old_reservation_does_not_let_others_jump_the_queue(): void
    {
        $first = $this->student();
        $second = $this->student();
        $book = Book::factory()->create();
        $this->reserve($this->student(), $book, 'done', 60);
        $this->reserve($first, $book, 'still', 30);
        $this->reserve($second, $book, 'still', 10);

        $this->actingAs($this->student())->get("/browse/{$book->id}")->assertDontSee('value="borrow"', false);
        $this->press($second, 'borrow', $book)->assertSessionHasErrors();
        $this->press($second, 'purchies', $book)->assertSessionHasErrors();
        $this->assertDatabaseCount('borrows', 0);
        $this->assertDatabaseCount('purchases', 0);

        $this->press($first, 'borrow', $book);
        $this->assertSame($first->id, Borrows::sole()->user_id);
    }

    public function test_the_first_in_the_queue_can_borrow_a_book_without_a_price(): void
    {
        $student = $this->student();
        $book = Book::factory()->create(['purchase_price' => null]);
        $this->reserve($student, $book);

        $this->actingAs($student)->get("/browse/{$book->id}")
            ->assertSee('value="borrow"', false)
            ->assertDontSee('value="purchies"', false);
    }

    public function test_a_student_reserves_a_borrowed_book_once(): void
    {
        $student = $this->student();
        $book = Book::factory()->create();
        $this->borrow($this->student(), $book);

        $this->press($student, 'reserve', $book)->assertSessionHas('success');
        $this->press($student, 'reserve', $book)->assertSessionHasErrors();

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_student_buys_a_book_once(): void
    {
        $student = $this->student();
        $book = Book::factory()->create(['purchase_price' => 20]);

        $this->press($student, 'purchies', $book)->assertSessionHas('success');
        $this->press($student, 'purchies', $book)->assertSessionHasErrors();

        $this->assertSame(1, Purchase::count());
        $this->assertFalse((bool) $book->fresh()->availability);
    }

    public function test_a_borrowed_book_or_a_book_without_a_price_cannot_be_bought(): void
    {
        $borrowed = Book::factory()->create(['purchase_price' => 20]);
        $this->borrow($this->student(), $borrowed);
        $free = Book::factory()->create(['purchase_price' => null]);

        $this->press($this->student(), 'purchies', $borrowed)->assertSessionHasErrors();
        $this->press($this->student(), 'purchies', $free)->assertSessionHasErrors();

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_a_changed_form_gives_a_clear_answer(): void
    {
        $student = $this->student();
        $book = Book::factory()->create();

        $this->press($student, 'borrow', $book, ['book_id' => 'changed'])->assertNotFound();
        $this->press($student, 'other', $book)->assertSessionHasErrors('submit');
    }

    public function test_search_finds_the_title_the_author_and_the_category(): void
    {
        $match = Book::factory()->create(['title' => 'River', 'author' => 'Nada', 'category' => 'Nature']);
        $other = Book::factory()->create(['title' => 'Stars', 'author' => 'Omar', 'category' => 'Space']);
        $student = $this->student();

        foreach (['River', 'Nada', 'Nature'] as $word) {
            $this->actingAs($student)->get('/browse?search='.$word)
                ->assertSee(url("/browse/{$match->id}"))
                ->assertDontSee(url("/browse/{$other->id}"));
        }
    }
}
