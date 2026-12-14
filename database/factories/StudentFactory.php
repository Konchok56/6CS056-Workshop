<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'name'          => "{$first} {$last}",
            'email'         => Str::lower(preg_replace('/[^A-Za-z]/', '', Str::ascii($first)).'.'.preg_replace('/[^A-Za-z]/', '', Str::ascii($last))).fake()->unique()->numberBetween(1, 999).'@example.com',
            'phone'         => '98'.fake()->numerify('########'),
            'address'       => fake()->city(),
            'date_of_birth' => fake()->dateTimeBetween('-35 years', '-18 years')->format('Y-m-d'),
        ];
    }
}
