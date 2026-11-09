<?php

namespace App\Services;

use App\Models\Course;
<<<<<<< HEAD
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CourseService
{
    public function createCourse(array $data): Course
    {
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
=======

class CourseService
{
    public function getAllCourses()
    {
        return Course::select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
        ])->latest()->get();
>>>>>>> cf632f58b38fa00540f9558e68cc8d67663b1388
    }
}
