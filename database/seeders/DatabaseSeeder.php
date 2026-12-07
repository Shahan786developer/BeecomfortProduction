<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ProcessSeeder::class,
            ColorSeeder::class,
            ArticleSeeder::class,
            EmployeeSeeder::class,
            ProcessRateSeeder::class,
        ]);
    }
}
