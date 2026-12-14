<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    // 47 students = 5 pages of 10, enough to test pagination.
    public function run(): void
    {
        Student::factory()->count(47)->create();
    }
}
