<?php

namespace App\Services;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function createEnrollment(array $data): Enrollment
    {
        return DB::transaction(function () use ($data) {
            return Enrollment::create($data);
        });
    }

    public function getAllEnrollments(): Collection
    {
        return Enrollment::with(['student', 'course'])->latest()->get();
    }

    public function getEnrollmentById(int $id): ?Enrollment
    {
        return Enrollment::with(['student', 'course'])->find($id);
    }

    public function updateEnrollment(int $id, array $data): ?Enrollment
    {
        $enrollment = Enrollment::find($id);

        if (! $enrollment) {
            return null;
        }

        $enrollment->fill($data);
        $enrollment->save();

        return $enrollment->fresh(['student', 'course']);
    }

    public function deleteEnrollment(int $id): bool
    {
        $enrollment = Enrollment::find($id);

        return $enrollment ? $enrollment->delete() : false;
    }

    public function getEnrollmentsByStudentId(int $studentId): Collection
    {
        return Enrollment::with(['student', 'course'])
            ->where('student_id', $studentId)
            ->get();
    }

    public function getEnrollmentsByCourseId(int $courseId): Collection
    {
        return Enrollment::with(['student', 'course'])
            ->where('course_id', $courseId)
            ->get();
    }

    public function getEnrollmentStatistics(): array
    {
        return [
            'total_enrollments' => Enrollment::count(),
            'approved_enrollments' => Enrollment::where('enrollment_status', 'Approved')->count(),
            'cancelled_enrollments' => Enrollment::where('enrollment_status', 'Cancelled')->count(),
            'pending_enrollments' => Enrollment::where('enrollment_status', 'Pending')->count(),
        ];
    }
}
