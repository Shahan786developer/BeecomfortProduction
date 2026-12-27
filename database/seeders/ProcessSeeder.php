<?php

namespace Database\Seeders;

use App\Models\Process;
use Illuminate\Database\Seeder;

class ProcessSeeder extends Seeder
{
    public function run(): void
    {
        Process::updateOrCreate(
            ['slug' => 'cutting'],
            ['name' => 'Cutting', 'sort_order' => 0, 'is_active' => true]
        );

        Process::updateOrCreate(
            ['slug' => 'ruff'],
            ['name' => 'Ruff', 'sort_order' => 1, 'is_active' => true]
        );

        Process::updateOrCreate(
            ['slug' => 'complete'],
            ['name' => 'Complete', 'sort_order' => 2, 'is_active' => true]
        );

        Process::updateOrCreate(
            ['slug' => 'packing'],
            ['name' => 'Packing', 'sort_order' => 3, 'is_active' => true]
        );
    }
}
