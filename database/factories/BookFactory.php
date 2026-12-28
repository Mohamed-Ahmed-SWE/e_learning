<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->unique()->word()),
            'author' => fake()->name(),
            'category' => fake()->randomElement(['Science', 'History', 'Stories']),
            'availability' => true,
            'purchase_price' => 20,
        ];
    }
}
