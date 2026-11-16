<?php

namespace App\Services\Student;

use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function getDashboardData(?Student $student): array
    {
        $recentEnrollments = $student
            ? $student->enrollments()
                ->with('course:id,course_code,course_name')
                ->latest()
                ->take(6)
                ->get()
            : collect();
        $currentCourses = $student
            ? $student->enrollments()
                ->with('course:id,course_code,course_name,units')
                ->where('enrollment_status', 'Approved')
                ->latest()
                ->take(4)
                ->get()
            : collect();

        return [
            'currentCourseCount' => $student
                ? $student->enrollments()->where('enrollment_status', 'Approved')->distinct('course_id')->count('course_id')
                : 0,
            'pendingCount' => $student
                ? $student->enrollments()->where('enrollment_status', 'Pending')->count()
                : 0,
            'currentCourses' => $currentCourses->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->course?->id,
                'code' => $enrollment->course?->course_code,
                'name' => $enrollment->course?->course_name ?? 'Course unavailable',
                'units' => $enrollment->course?->units,
            ])->unique('id')->values(),
            'recentActivities' => $recentEnrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'courseName' => $enrollment->course?->course_name ?? 'Course unavailable',
                'courseCode' => $enrollment->course?->course_code ?? '-',
                'status' => $enrollment->enrollment_status,
                'createdAt' => $enrollment->created_at?->toIso8601String(),
            ])->values(),
        ];
    }

    public function getActiveEnrollments(?Student $student): SupportCollection
    {
        return $student
            ? $student->enrollments()
                ->whereIn('enrollment_status', ['Pending', 'Approved'])
                ->pluck('enrollment_status', 'course_id')
            : collect();
    }

    public function enrollStudentInCourse(int $userId, int $courseId): Enrollment|false|null
    {
        return DB::transaction(function () use ($userId, $courseId): Enrollment|false|null {
            $student = Student::forUser($userId)->lockForUpdate()->first();

            if (! $student) {
                return null;
            }

            $alreadyEnrolled = $student->enrollments()
                ->where('course_id', $courseId)
                ->whereIn('enrollment_status', ['Pending', 'Approved'])
                ->exists();

            if ($alreadyEnrolled) {
                return false;
            }

            return $student->enrollments()->create([
                'course_id' => $courseId,
                'enrollment_date' => now(),
            ]);
        });
    }

    public function getStudentEnrollments(int $userId): LengthAwarePaginator
    {
        return Enrollment::query()
            ->with('course:id,course_code,course_name')
            ->whereHas('student', fn ($query) => $query->where('user_id', $userId))
            ->latest()
            ->paginate(10);
    }

    public function getEnrollmentsByStudentId(int $studentId): Collection
    {
        return Enrollment::with(['student', 'course'])
            ->where('student_id', $studentId)
            ->get();
    }
}
