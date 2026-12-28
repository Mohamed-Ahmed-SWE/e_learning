<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'student'] as $role) {
            Role::firstOrCreate(['role_name' => $role]);
        }
    }
}
