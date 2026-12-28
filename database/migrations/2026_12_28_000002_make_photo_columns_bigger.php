<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** A BLOB in MySQL holds 64 KB, and the site accepts photos up to 2 MB. SQLite has no such limit. */
    public function up(): void
    {
        $this->change('MEDIUMBLOB');
    }

    public function down(): void
    {
        $this->change('BLOB');
    }

    private function change(string $type): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            return;
        }

        foreach (['users', 'books'] as $table) {
            DB::statement("ALTER TABLE {$table} MODIFY photo {$type} NULL");
        }
    }
};
