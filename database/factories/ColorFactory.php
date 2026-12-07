<?php

namespace Database\Factories;

use App\Models\Color;
use Illuminate\Database\Eloquent\Factories\Factory;

class ColorFactory extends Factory
{
    protected $model = Color::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'hex_code' => fake()->hexColor(),
            'text_color' => '#0f172a',
            'is_active' => true,
        ];
    }
}
