<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Penalty;
use Database\Seeders\PenaltiesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenaltyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PenaltiesSeeder::class);
    }

    public function test_low_penalty_blocks_borrow(): void
    {
        $student = $this->student();
        $student->penalties()->attach(1);

        $this->press($student, 'borrow', Book::factory()->create())->assertRedirect('/')->assertSessionHas('error');

        $this->assertDatabaseCount('borrows', 0);
    }

    public function test_low_penalty_blocks_reserve(): void
    {
        $student = $this->student();
        $student->penalties()->attach(1);
        $book = Book::factory()->create();
        $this->borrow($this->student(), $book);

        $this->press($student, 'reserve', $book)->assertRedirect('/');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_low_penalty_does_not_block_opening_a_book(): void
    {
        $student = $this->student();
        $student->penalties()->attach(1);

        $this->actingAs($student)->get('/browse/'.Book::factory()->create()->id)->assertOk();
    }

    public function test_high_penalty_blocks_opening_a_book(): void
    {
        $student = $this->student();
        $student->penalties()->attach(2);

        $this->actingAs($student)->get('/browse/'.Book::factory()->create()->id)->assertRedirect('/');
        $this->get('/')->assertSee('HIGH penalty');
    }

    public function test_high_penalty_blocks_every_button(): void
    {
        $student = $this->student();
        $student->penalties()->attach(2);
        $book = Book::factory()->create();

        foreach (['borrow', 'reserve', 'purchies'] as $button) {
            $this->press($student, $button, $book)->assertRedirect('/');
        }

        $this->assertDatabaseCount('borrows', 0);
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_home_page_shows_no_penalty_message_after_a_success(): void
    {
        $this->withSession(['success' => 'Done'])->get('/')->assertDontSee('panelty')->assertDontSee('penalty');
    }

    public function test_low_is_seven_days_and_high_is_fifteen(): void
    {
        $this->travelTo('2026-01-01 10:00');
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)->post("/user/{$student->id}", ['penalty_id' => 1]);
        $this->actingAs($admin)->post("/user/{$student->id}", ['penalty_id' => 2]);

        $this->assertStringStartsWith('2026-01-08', Penalty::find(1)->duration);
        $this->assertStringStartsWith('2026-01-16', Penalty::find(2)->duration);
        $this->assertSame(2, $student->penalties()->count());
    }

    public function test_admin_removes_a_penalty(): void
    {
        $student = $this->student();
        $student->penalties()->attach([1, 2]);

        $this->actingAs($this->admin())->post("/user/{$student->id}/penalties", ['penalty_ids' => [2]]);

        $this->assertTrue($student->hasPenalty(1));
        $this->assertFalse($student->hasPenalty(2));
    }

    public function test_only_students_get_penalties(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post("/user/{$admin->id}", ['penalty_id' => 1])->assertSessionHas('error');

        $this->assertSame(0, $admin->penalties()->count());
    }
}
