<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'cnic' => fake()->unique()->numerify('#####-#######-#'),
            'phone' => fake()->numerify('03##-#######'),
            'age' => fake()->numberBetween(20, 50),
            'designation' => fake()->randomElement(['Ruff Operator', 'Complete Operator', 'Helper']),
            'is_active' => true,
        ];
    }
}
