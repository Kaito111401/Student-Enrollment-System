<?php

namespace App\Services\Admin;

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
        'student_region',
        'student_province',
        'student_city',
        'student_barangay',
        'student_postal_code',
        'student_gender',
        'student_place_of_birth',
        'student_nationality',
        'student_second_nationality',
        'student_religion',
        'student_guardian_name',
        'student_guardian_phone',
        'student_guardian_address',
    ];

    public function paginateUsers(): LengthAwarePaginator
    {
        return User::query()
            ->with('student')
            ->latest()
            ->paginate(10);
    }

    public function getAllStudents(): Collection
    {
        return Student::with(['user:id,name,email', 'enrollments.course'])->latest()->get();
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

    public function saveStudentProfileForUser(int $userId, array $data): Student
    {
        unset($data['user_id']);
        $data = $this->sanitizeTextFields($data);
        $this->validateStudentPhone($data['student_phone'] ?? null);
        $this->validateStudentPhone($data['student_guardian_phone'] ?? null);

        return DB::transaction(function () use ($userId, $data): Student {
            return Student::updateOrCreate(
                ['user_id' => $userId],
                $data,
            )->load('user');
        });
    }

    public function updateUserRole(int $userId, string $role): User
    {
        return DB::transaction(function () use ($userId, $role): User {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $user->role = $role;
            $user->save();

            return $user;
        });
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

        if (! preg_match('/^\+639(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{9}$/', $phone)) {
            throw new \InvalidArgumentException('Phone numbers must start with +639 and contain 9 more digits.');
        }
    }

    public function deleteStudent(int $id): bool
    {
        $student = Student::find($id);

        return $student
            ? DB::transaction(fn () => (bool) $student->delete())
            : false;
    }

    public function deleteStudentUser(int $userId): bool
    {
        $user = User::where('role', 'student')->find($userId);

        return $user
            ? DB::transaction(fn () => (bool) $user->delete())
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

    public function getActiveStudents(): Collection
    {
        return Student::with(['user', 'enrollments.course'])
            ->whereHas('enrollments', fn ($query) => $query->withStatus('Approved'))
            ->latest()
            ->get();
    }

}
