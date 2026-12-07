<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            ['name' => 'Muhammad Aslam', 'cnic' => '42101-1234567-1', 'phone' => '0300-1234567', 'age' => 32, 'designation' => 'Ruff Operator'],
            ['name' => 'Ali Raza', 'cnic' => '42101-2345678-2', 'phone' => '0301-2345678', 'age' => 28, 'designation' => 'Complete Operator'],
            ['name' => 'Shahid Mehmood', 'cnic' => '42101-3456789-3', 'phone' => '0302-3456789', 'age' => 36, 'designation' => 'Ruff Operator'],
            ['name' => 'Waqas Ahmed', 'cnic' => '42101-4567890-4', 'phone' => '0303-4567890', 'age' => 25, 'designation' => 'Complete Operator'],
            ['name' => 'Rizwan Khan', 'cnic' => '42101-5678901-5', 'phone' => '0304-5678901', 'age' => 41, 'designation' => 'Helper'],
        ];

        foreach ($employees as $employee) {
            Employee::firstOrCreate(['cnic' => $employee['cnic']], $employee + ['is_active' => true]);
        }
    }
}
