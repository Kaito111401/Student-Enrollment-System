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
        $nationality = fake()->randomElement(array_keys(config('student_profile.countries')));

        return [
            'user_id' => User::factory(),
            'student_firstname' => fake()->firstName(),
            'student_lastname' => fake()->lastName(),
            'student_middlename' => fake()->optional()->firstName(),
            'student_email' => fake()->unique()->safeEmail(),
            'student_phone' => $this->phoneNumber(),
            'student_address' => fake()->address(),
            'student_region' => 'Central Luzon',
            'student_province' => 'Bulacan',
            'student_city' => 'Baliuag',
            'student_barangay' => 'Poblacion',
            'student_postal_code' => '3006',
            'student_gender' => fake()->randomElement(['Female', 'Male', 'Other']),
            'student_birthdate' => fake()->dateTimeBetween('-30 years', '-18 years')->format('Y-m-d'),
            'student_place_of_birth' => fake()->city(),
            'student_nationality' => $nationality,
            'student_second_nationality' => null,
            'student_religion' => fake()->optional()->randomElement(config('student_profile.religions')),
            'student_guardian_name' => fake()->name(),
            'student_guardian_phone' => $this->phoneNumber(),
            'student_guardian_address' => fake()->address(),
        ];
    }

    private function phoneNumber(): string
    {
        do {
            $phoneNumber = '+63'.fake()->numerify('9#########');
        } while (preg_match('/(.)\1{5}/', substr($phoneNumber, 3)) === 1);

        return $phoneNumber;
    }
}
