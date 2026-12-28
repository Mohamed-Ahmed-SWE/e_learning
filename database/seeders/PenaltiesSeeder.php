<?php

namespace Database\Seeders;

use App\Models\Penalty;
use Illuminate\Database\Seeder;

class PenaltiesSeeder extends Seeder
{
    /** The code uses these two by their numbers, so the numbers are written here. */
    public function run(): void
    {
        $penalties = [
            Penalty::LOW => ['LOW', 'Blocks borrowing and reserving'],
            Penalty::HIGH => ['HIGH', 'Blocks opening a book'],
        ];

        foreach ($penalties as $id => [$level, $description]) {
            Penalty::findOr($id, fn () => Penalty::forceCreate([
                'id' => $id,
                'penalty_type' => $level,
                'severity_level' => $level,
                'description' => $description,
            ]));
        }
    }
}
