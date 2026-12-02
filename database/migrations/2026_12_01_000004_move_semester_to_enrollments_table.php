<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->string('semester', 20)->nullable();
        });

        $this->copyCourseSemestersToEnrollments();
        $this->makeSectionsUniqueAcrossSemesters();

        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique('courses_academic_offering_unique');
            $table->unique(
                ['course_code', 'year_level', 'school_year', 'section'],
                'courses_academic_section_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique('courses_academic_section_unique');
            $table->unique(
                ['course_code', 'year_level', 'school_year', 'semester', 'section'],
                'courses_academic_offering_unique',
            );
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('semester');
        });
    }

    private function copyCourseSemestersToEnrollments(): void
    {
        DB::table('enrollments as e')
            ->join('courses as c', 'c.id', '=', 'e.course_id')
            ->whereNotNull('c.semester')
            ->select('e.id as enrollment_id', 'c.semester as semester')
            ->orderBy('e.id')
            ->chunk(500, function ($enrollments): void {
                foreach ($enrollments as $enrollment) {
                    DB::table('enrollments')
                        ->where('id', $enrollment->enrollment_id)
                        ->update(['semester' => $enrollment->semester]);
                }
            });
    }

    private function makeSectionsUniqueAcrossSemesters(): void
    {
        $courses = DB::table('courses')
            ->whereNotNull('course_code')
            ->whereNotNull('year_level')
            ->whereNotNull('school_year')
            ->whereNotNull('section')
            ->select('id', 'course_code', 'year_level', 'school_year', 'semester', 'section')
            ->orderBy('course_code')
            ->orderBy('year_level')
            ->orderBy('school_year')
            ->orderByRaw("CASE semester WHEN '1st Semester' THEN 1 WHEN '2nd Semester' THEN 2 ELSE 3 END")
            ->orderBy('section')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (object $course): string => serialize([
                $course->course_code,
                $course->year_level,
                $course->school_year,
            ]));

        foreach ($courses as $group) {
            $sectionCounts = $group->countBy(fn (object $course): string => $course->section);

            if ($sectionCounts->max() < 2) {
                continue;
            }

            $yearNumber = match ($group->first()->year_level) {
                '1st Year' => 1,
                '2nd Year' => 2,
                '3rd Year' => 3,
                '4th Year' => 4,
                default => null,
            };

            if ($yearNumber === null) {
                continue;
            }

            $largestSequence = $group
                ->map(fn (object $course): int => $this->sectionSequence($course->section, $yearNumber))
                ->max() ?? 0;
            $seenSections = [];

            foreach ($group as $course) {
                if (! isset($seenSections[$course->section])) {
                    $seenSections[$course->section] = true;

                    continue;
                }

                do {
                    $largestSequence++;
                    $section = $yearNumber.$this->numberToLetters($largestSequence);
                } while ($sectionCounts->has($section) || isset($seenSections[$section]));

                DB::table('courses')
                    ->where('id', $course->id)
                    ->update(['section' => $section]);

                $seenSections[$section] = true;
            }
        }
    }

    private function sectionSequence(string $section, int $yearNumber): int
    {
        $prefix = (string) $yearNumber;

        if (! str_starts_with($section, $prefix)) {
            return 0;
        }

        $letters = substr($section, strlen($prefix));

        if ($letters === '' || ! preg_match('/^[A-Z]+$/', $letters)) {
            return 0;
        }

        $number = 0;

        foreach (str_split($letters) as $letter) {
            $number = ($number * 26) + ord($letter) - ord('A') + 1;
        }

        return $number;
    }

    private function numberToLetters(int $number): string
    {
        $letters = '';

        while ($number > 0) {
            $number--;
            $letters = chr(ord('A') + ($number % 26)).$letters;
            $number = intdiv($number, 26);
        }

        return $letters;
    }
};
