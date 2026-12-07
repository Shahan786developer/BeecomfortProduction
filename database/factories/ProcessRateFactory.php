<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Process;
use App\Models\ProcessRate;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProcessRateFactory extends Factory
{
    protected $model = ProcessRate::class;

    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'process_id' => Process::factory(),
            'rate_std' => fake()->randomFloat(2, 1, 20),
            'rate_plus' => fake()->randomFloat(2, 1, 25),
        ];
    }
}
