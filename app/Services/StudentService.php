<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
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

    public function getStudentForUser(int $userId): ?Student
    {
        return Student::forUser($userId)->first();
    }

    public function getStudentProfileFormData(int $userId): array
    {
        return [
            'student' => $this->getStudentForUser($userId),
            'courses' => Course::forStudentForm()->get(),
        ];
    }

    public function saveStudentProfile(int $userId, array $data): Student
    {
        $data = $this->sanitizeTextFields($data);
        $this->validateStudentPhone($data['student_phone'] ?? null);
        $this->validateStudentPhone($data['student_guardian_phone'] ?? null);

        return DB::transaction(fn () => Student::updateOrCreate(
            ['user_id' => $userId],
            $data,
        ));
    }

    public function getStudentDashboardData(int $userId): array
    {
        $student = $this->getStudentForUser($userId);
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
            'studentName' => $student?->full_name ?? User::forPortalGreeting()->findOrFail($userId)->name,
            'hasStudentProfile' => $student !== null,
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

    /**
     * @return array{courses: LengthAwarePaginator, activeEnrollments: \Illuminate\Support\Collection, hasStudentProfile: bool}
     */
    public function getStudentCoursePageData(int $userId): array
    {
        $student = $this->getStudentForUser($userId);
        $activeEnrollments = $student
            ? $student->enrollments()
                ->whereIn('enrollment_status', ['Pending', 'Approved'])
                ->pluck('enrollment_status', 'course_id')
            : collect();

        return [
            'courses' => Course::forStudentPortal()->paginate(12),
            'activeEnrollments' => $activeEnrollments,
            'hasStudentProfile' => $student !== null,
        ];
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
