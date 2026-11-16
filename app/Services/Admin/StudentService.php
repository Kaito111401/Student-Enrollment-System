<?php

namespace App\Services\Admin;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StudentService
{
    private const SANITIZED_TEXT_FIELDS = [
        'student_firstname',
        'student_middlename',
        'student_lastname',
        'student_email',
        'student_phone',
        'student_address',
        'student_gender',
        'student_nationality',
        'student_religion',
        'student_guardian_name',
        'student_guardian_phone',
        'student_guardian_address',
        'student_program',
        'student_year',
    ];

    public function createStudent(array $data): Student
    {
        $data = $this->sanitizeTextFields($data);
        $this->validateStudentPhone($data['student_phone'] ?? null);
        $this->validateStudentPhone($data['student_guardian_phone'] ?? null);

        return DB::transaction(fn () => Student::create($data));
    }

    public function paginateStudents(): LengthAwarePaginator
    {
        return Student::forIndex()->paginate(10);
    }

    /**
     * @return array{users: Collection, courses: Collection}
     */
    public function getCreateFormOptions(): array
    {
        return [
            'users' => User::availableForStudentProfile()->get(),
            'courses' => Course::forStudentForm()->get(),
        ];
    }

    public function getStudentFormCourses(): Collection
    {
        return Course::forStudentForm()->get();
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
        $data = $this->sanitizeTextFields($data);
        $this->validateStudentPhone($data['student_phone'] ?? null);
        $this->validateStudentPhone($data['student_guardian_phone'] ?? null);

        $student = Student::find($id);

        if (! $student) {
            return null;
        }

        $student->update($data);

        return $student->fresh(['user', 'enrollments.course']);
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

    private function validateStudentPhone(?string $phone): void
    {
        if ($phone === null || $phone === '') {
            return;
        }

        if (! preg_match('/^\+63(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{10}$/', $phone)) {
            throw new \InvalidArgumentException('Phone numbers must start with +63 and contain 10 digits.');
        }
    }

    public function deleteStudent(int $id): bool
    {
        $student = Student::find($id);

        return $student
            ? DB::transaction(fn () => (bool) $student->delete())
            : false;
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

}
