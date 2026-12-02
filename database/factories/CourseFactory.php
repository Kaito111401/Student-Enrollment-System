<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_code' => fake()->unique()->bothify('???-###'),
            'course_name' => fake()->words(3, true),
            'course_description' => fake()->paragraph(),
            'units' => fake()->numberBetween(1, 6),
            'year_level' => '1st Year',
            'section' => '1A',
            'school_year' => '2026-2027',
        ];
    }
}
