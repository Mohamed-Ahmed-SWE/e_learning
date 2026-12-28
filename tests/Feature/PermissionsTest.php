<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrows;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    private array $book = ['title' => 'New', 'author' => 'A', 'category' => 'C', 'availability' => 1, 'purchase_price' => 5];

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $book = Book::factory()->create();

        foreach (['/browse', "/browse/{$book->id}", '/books', '/user', '/profile'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_student_cannot_open_the_books_page(): void
    {
        $this->actingAs($this->student())->get('/books')->assertForbidden();
    }

    public function test_student_cannot_add_a_book(): void
    {
        $this->actingAs($this->student())->post('/books', $this->book);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_student_cannot_edit_a_book(): void
    {
        $book = Book::factory()->create(['title' => 'Old']);

        $this->actingAs($this->student())->put("/books/{$book->id}", $this->book);

        $this->assertSame('Old', $book->fresh()->title);
    }

    public function test_student_cannot_delete_a_book(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->student())->post("/books/{$book->id}");

        $this->assertModelExists($book);
    }

    public function test_student_cannot_manage_users(): void
    {
        $student = $this->student();
        $other = $this->student();

        $this->actingAs($student)->get('/user')->assertForbidden();
        $this->actingAs($student)->post('/user', [])->assertForbidden();
        $this->actingAs($student)->put("/user/{$other->id}", [])->assertForbidden();
        $this->actingAs($student)->delete("/user/{$other->id}")->assertForbidden();
        $this->actingAs($student)->post("/user/{$other->id}", [])->assertForbidden();
        $this->actingAs($student)->post("/user/{$other->id}/penalties", [])->assertForbidden();
    }

    public function test_student_cannot_return_a_book(): void
    {
        $student = $this->student();
        $book = Book::factory()->create();
        $borrow = $this->borrow($student, $book);

        $this->press($student, 'returnbook', $book);

        $this->assertNull($borrow->fresh()->returned_at);
    }

    public function test_student_cannot_borrow_in_the_name_of_another_student(): void
    {
        $student = $this->student();
        $victim = $this->student();
        $book = Book::factory()->create();

        $this->press($student, 'borrow', $book, ['user_id' => encrypt($victim->id)]);

        $this->assertSame($student->id, Borrows::sole()->user_id);
    }

    public function test_admin_opens_the_books_and_users_pages(): void
    {
        $admin = $this->admin();
        Book::factory()->create();

        $this->actingAs($admin)->get('/books')->assertOk();
        $this->actingAs($admin)->get('/user')->assertOk();
    }

    public function test_only_the_admin_sees_the_links_of_the_admin_pages(): void
    {
        $this->actingAs($this->admin())->get('/')->assertSee('href="'.url('user').'"', false);
        $this->actingAs($this->student())->get('/')->assertDontSee('href="'.url('user').'"', false);
        $this->actingAs($this->student())->get('/profile')->assertDontSee('href="'.url('user').'"', false);
    }

    public function test_a_name_cannot_run_code_in_the_admin_page(): void
    {
        $this->student()->forceFill(['name' => "x');alert(1);('"])->save();
        Book::factory()->create(['title' => "A Reader's Guide"]);
        $admin = $this->admin();

        $users = $this->actingAs($admin)->get('/user')->assertOk()->getContent();
        $books = $this->actingAs($admin)->get('/books')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/dispatch\([^)]*alert/s', html_entity_decode($users, ENT_QUOTES));
        $this->assertStringNotContainsString("Reader's Guide-", html_entity_decode($books, ENT_QUOTES));
    }

    public function test_links_that_do_not_exist_do_not_crash(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/user/create')->assertMethodNotAllowed();
        $this->actingAs($user)->get('/browse/999')->assertNotFound();
    }
}
