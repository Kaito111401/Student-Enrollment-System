<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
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

        return DB::transaction(fn () => Course::create($data));
    }

    public function getAllCourses(): Collection
    {
        return Course::with('enrollments.student')->latest()->get();
    }

    public function getCourseById(int $id): ?Course
    {
        return Course::with('enrollments.student')->find($id);
    }

    public function updateCourse(int $id, array $data): ?Course
    {
        $course = Course::find($id);

        if (! $course) {
            return null;
        }

        $data = $this->sanitizeTextFields($data);
        $course->update($data);

        return $course->fresh('enrollments.student');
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
        return Student::query()
            ->whereHas('enrollments', fn ($query) => $query->where('course_id', $courseId))
            ->latest()
            ->get();
    }

    public function getCourseEnrollmentStats(int $courseId): array
    {
        $course = Course::findOrFail($courseId);

        return [
            'course_id' => $course->id,
            'course_name' => $course->course_name,
            'student_count' => Student::whereHas(
                'enrollments',
                fn ($query) => $query->where('course_id', $courseId),
            )->count(),
            'enrollment_count' => Enrollment::where('course_id', $courseId)->count(),
        ];
    }

    public function getAvailableCourses(): Collection
    {
        return $this->getAllCourses();
    }

    public function getCoursesForStudent(int $studentId): Collection
    {
        return Course::query()
            ->whereHas('enrollments', fn ($query) => $query->where('student_id', $studentId))
            ->with('enrollments')
            ->latest()
            ->get();
    }

    private function sanitizeTextFields(array $data): array
    {
        foreach (self::SANITIZED_TEXT_FIELDS as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim(strip_tags($data[$field]));
            }
        }

        return $data;
    }
}
