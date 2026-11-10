<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StudentService
{
    public function createStudent(array $data): Student
    {
        $this->validateStudentPhone($data['student_phone'] ?? null);
        $this->validateStudentPhone($data['student_guardian_phone'] ?? null);

        return DB::transaction(fn () => Student::create($data));
    }

    public function getAllStudents(): Collection
    {
        return Student::with(['user', 'enrollments.course'])->latest()->get();
    }

    public function getStudentById(int $id): ?Student
    {
        return Student::with(['user', 'enrollments.course'])->find($id);
    }

    public function updateStudent(int $id, array $data): ?Student
    {
        $this->validateStudentPhone($data['student_phone'] ?? null);
        $this->validateStudentPhone($data['student_guardian_phone'] ?? null);

        $student = Student::find($id);

        if (! $student) {
            return null;
        }

        $student->update($data);

        return $student->fresh(['user', 'enrollments.course']);
    }

    private function validateStudentPhone(?string $phone): void
    {
        if ($phone === null || $phone === '') {
            return;
        }

        if (! preg_match('/^\+63[0-9]{10}$/', $phone)) {
            throw new \InvalidArgumentException('Phone numbers must start with +63 and contain exactly 10 additional digits.');
        }
    }

    public function deleteStudent(int $id): bool
    {
        $student = Student::find($id);

        return $student
            ? DB::transaction(fn () => (bool) $student->delete())
            : false;
    }

    public function getCoursesForStudent(int $studentId): Collection
    {
        return Course::query()
            ->whereHas('enrollments', fn ($query) => $query->where('student_id', $studentId))
            ->with('enrollments')
            ->latest()
            ->get();
    }

    public function getStudentEnrollmentStats(int $studentId): array
    {
        $student = Student::withCount('enrollments')->findOrFail($studentId);
        $coursesCount = $student->enrollments()
            ->distinct('course_id')
            ->count('course_id');

        return [
            'student_id' => $student->id,
            'student_name' => $student->full_name,
            'course_count' => $coursesCount,
            'enrollment_count' => $student->enrollments_count,
        ];
    }

    public function getStudentsByProgram(string $program): Collection
    {
        return Student::with(['user', 'enrollments.course'])
            ->where('student_program', $program)
            ->latest()
            ->get();
    }

    public function getStudentsByDepartment(string $department): Collection
    {
        return $this->getStudentsByProgram($department);
    }

    public function getActiveStudents(): Collection
    {
        return Student::with(['user', 'enrollments.course'])
            ->whereHas('enrollments', fn ($query) => $query->where('enrollment_status', 'Approved'))
            ->latest()
            ->get();
    }

    public function getStudentCourses(int $studentId): Collection
    {
        return $this->getCoursesForStudent($studentId);
    }
}
