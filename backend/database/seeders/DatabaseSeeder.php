<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // One transaction: SQLite would otherwise write to disk after every insert.
        DB::transaction(fn () => $this->call([CatalogSeeder::class, HomeSeeder::class]));
    }
}
