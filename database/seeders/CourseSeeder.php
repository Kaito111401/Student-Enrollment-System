<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    private const SCHOOL_YEAR = '2026-2027';

    private const YEAR_LEVELS = [
        1 => '1st Year',
        2 => '2nd Year',
        3 => '3rd Year',
        4 => '4th Year',
    ];

    private const SECTIONS = ['A', 'B', 'C'];

    private const PROGRAMS = [
        [
            'code' => 'BSCS',
            'name' => 'Bachelor of Science in Computer Science',
            'description' => 'An undergraduate program focused on computing, software development, and computer systems.',
        ],
        [
            'code' => 'BSIS',
            'name' => 'Bachelor of Science in Information Systems',
            'description' => 'An undergraduate program focused on information technology and its use in organizations.',
        ],
        [
            'code' => 'BSCRIM',
            'name' => 'Bachelor of Science in Criminology',
            'description' => 'An undergraduate program focused on criminology, law enforcement, and public safety.',
        ],
        [
            'code' => 'BSPSYCH',
            'name' => 'Bachelor of Science in Psychology',
            'description' => 'An undergraduate program focused on human behavior and mental processes.',
        ],
        [
            'code' => 'BSTM',
            'name' => 'Bachelor of Science in Tourism Management',
            'description' => 'An undergraduate program focused on tourism, travel, and hospitality management.',
        ],
        [
            'code' => 'BSMLS',
            'name' => 'Bachelor of Science in Medical Laboratory Science',
            'description' => 'An undergraduate program in medical laboratory science, formerly known as Medical Technology.',
        ],
    ];

    public function run(): void
    {
        foreach (self::PROGRAMS as $program) {
            foreach (self::YEAR_LEVELS as $yearNumber => $yearLevel) {
                foreach (self::SECTIONS as $sectionLetter) {
                    Course::firstOrCreate(
                        [
                            'course_code' => $program['code'],
                            'year_level' => $yearLevel,
                            'school_year' => self::SCHOOL_YEAR,
                            'section' => $yearNumber.$sectionLetter,
                        ],
                        [
                            'course_name' => $program['name'],
                            'course_description' => $program['description'],
                            'units' => 3,
                        ],
                    );
                }
            }
        }
    }
}
