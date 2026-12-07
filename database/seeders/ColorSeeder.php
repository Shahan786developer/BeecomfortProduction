<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    public function run(): void
    {
        $colors = [
            ['name' => 'White', 'hex_code' => '#ffffff', 'text_color' => '#0f172a'],
            ['name' => 'Black', 'hex_code' => '#111827', 'text_color' => '#ffffff'],
            ['name' => 'Skin', 'hex_code' => '#f2c9a4', 'text_color' => '#3f2a1d'],
            ['name' => 'Navy', 'hex_code' => '#1e3a8a', 'text_color' => '#ffffff'],
            ['name' => 'Grey', 'hex_code' => '#94a3b8', 'text_color' => '#0f172a'],
            ['name' => 'Maroon', 'hex_code' => '#7f1d1d', 'text_color' => '#ffffff'],
            ['name' => 'Sky Blue', 'hex_code' => '#bae6fd', 'text_color' => '#0c4a6e'],
            ['name' => 'Pink', 'hex_code' => '#fbcfe8', 'text_color' => '#831843'],
        ];

        foreach ($colors as $color) {
            Color::firstOrCreate(['name' => $color['name']], $color + ['is_active' => true]);
        }
    }
}
