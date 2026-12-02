<?php

namespace App\Services\Admin;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CourseService
{
    private const SANITIZED_TEXT_FIELDS = [
        'course_code',
        'course_name',
        'course_description',
    ];

    public function createCourse(array $data): Course
    {
        $data = $this->sanitizeTextFields($data);

        return DB::transaction(function () use ($data): Course {
            $data['section'] = $this->nextSection($data);

            return Course::create($data);
        });
    }

    public function getPaginatedCourses(int $perPage = 10): LengthAwarePaginator
    {
        return Course::forIndex()->paginate($perPage);
    }

    public function getAllCourses(): Collection
    {
        return Course::withEnrollmentStudents()->latest()->get();
    }

    public function getCourseById(int $id): ?Course
    {
        return Course::withEnrollmentStudents()->find($id);
    }

    public function updateCourse(int $id, array $data): ?Course
    {
        $data = $this->sanitizeTextFields($data);

        return DB::transaction(function () use ($id, $data): ?Course {
            $course = Course::query()->lockForUpdate()->find($id);

            if (! $course) {
                return null;
            }

            $groupFields = ['course_code', 'year_level', 'school_year'];
            $groupChanged = collect($groupFields)->contains(
                fn (string $field) => \array_key_exists($field, $data) && $data[$field] !== $course->{$field},
            );

            if ($groupChanged) {
                $data['section'] = $this->nextSection(
                    array_merge($course->only($groupFields), array_intersect_key($data, array_flip($groupFields))),
                    (int) $course->getKey(),
                );
            }

            $course->update($data);

            return $course->fresh('enrollments.student');
        });
    }

    public function deleteCourse(int $id): bool
    {
        $course = Course::find($id);

        if (! $course || $course->enrollments()->exists()) {
            return false;
        }

        return DB::transaction(fn () => (bool) $course->delete());
    }

    public function getStudentsInCourse(int $courseId): Collection
    {
        return Student::enrolledInCourse($courseId)
            ->latest()
            ->get();
    }

    public function getCourseEnrollmentStats(int $courseId): array
    {
        $course = Course::findOrFail($courseId);

        return [
            'course_id' => $course->id,
            'course_name' => $course->course_name,
            'student_count' => Student::enrolledInCourse($courseId)->count(),
            'enrollment_count' => Enrollment::forCourse($courseId)->count(),
        ];
    }

    private function sanitizeTextFields(array $data): array
    {
        foreach (self::SANITIZED_TEXT_FIELDS as $field) {
            if (isset($data[$field]) && \is_string($data[$field])) {
                $data[$field] = trim(strip_tags($data[$field]));
            }
        }

        return $data;
    }

    /**
     * @param  array{course_code: string, year_level: string, school_year: string}  $group
     */
    private function nextSection(array $group, ?int $ignoreCourseId = null): string
    {
        $yearNumber = match ($group['year_level']) {
            '1st Year' => 1,
            '2nd Year' => 2,
            '3rd Year' => 3,
            '4th Year' => 4,
            default => throw new \InvalidArgumentException('Unsupported course year level.'),
        };

        $courses = Course::query()
            ->where('course_code', $group['course_code'])
            ->where('year_level', $group['year_level'])
            ->where('school_year', $group['school_year'])
            ->when($ignoreCourseId, fn ($query) => $query->where('id', '<>', $ignoreCourseId))
            ->lockForUpdate()
            ->pluck('section');

        $largestSequence = 0;

        foreach ($courses as $section) {
            if (! \is_string($section) || ! str_starts_with($section, (string) $yearNumber)) {
                continue;
            }

            $letters = substr($section, \strlen((string) $yearNumber));

            if ($letters !== '' && \preg_match('/^[A-Z]+$/', $letters)) {
                $largestSequence = max($largestSequence, $this->lettersToNumber($letters));
            }
        }

        return $yearNumber.$this->numberToLetters($largestSequence + 1);
    }

    private function lettersToNumber(string $letters): int
    {
        $number = 0;

        foreach (\str_split($letters) as $letter) {
            $number = ($number * 26) + \ord($letter) - \ord('A') + 1;
        }

        return $number;
    }

    private function numberToLetters(int $number): string
    {
        $letters = '';

        while ($number > 0) {
            $number--;
            $letters = \chr(\ord('A') + ($number % 26)).$letters;
            $number = intdiv($number, 26);
        }

        return $letters;
    }
}
