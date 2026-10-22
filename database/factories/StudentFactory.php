<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'student_firstname' => fake()->firstName(),
            'student_lastname' => fake()->lastName(),
            'student_middlename' => fake()->optional()->firstName(),
            'student_email' => fake()->unique()->safeEmail(),
            'student_phone' => fake()->phoneNumber(),
            'student_address' => fake()->address(),
            'student_gender' => fake()->randomElement(['Female', 'Male', 'Other']),
            'student_birthdate' => fake()->dateTimeBetween('-30 years', '-18 years')->format('Y-m-d'),
            'student_nationality' => fake()->country(),
            'student_religion' => fake()->optional()->word(),
            'student_guardian_name' => fake()->name(),
            'student_guardian_phone' => fake()->phoneNumber(),
            'student_guardian_address' => fake()->address(),
            'student_program' => fake()->words(2, true),
            'student_year' => fake()->randomElement(['1st Year', '2nd Year', '3rd Year', '4th Year']),
        ];
    }
}
