<?php

namespace App\Services\Student;

use App\Models\Student;
use App\Models\User;
use App\Models\Enrollment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    public function __construct(
        private readonly CourseService $courseService,
        private readonly EnrollmentService $enrollmentService,
    ) {}

    public function getStudentForUser(int $userId): ?Student
    {
        return Student::forUser($userId)->first();
    }

    public function getStudentProfileFormData(int $userId): array
    {
        return [
            'student' => $this->getStudentForUser($userId),
            'countries' => config('student_profile.countries'),
            'religions' => config('student_profile.religions'),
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

        return [
            'studentName' => $student?->full_name ?? User::forPortalGreeting()->findOrFail($userId)->name,
            'hasStudentProfile' => $student !== null,
            ...$this->enrollmentService->getDashboardData($student),
        ];
    }

    public function getStudentCoursePageData(int $userId, array $filters): array
    {
        $student = $this->getStudentForUser($userId);

        return [
            'courses' => $this->courseService->paginateStudentPortalCourses($filters),
            'activeEnrollments' => $this->enrollmentService->getActiveEnrollments($student),
            'availableSchoolYears' => $this->courseService->getAvailableSchoolYears(),
            'filters' => $filters,
            'hasStudentProfile' => $student !== null,
        ];
    }

    public function enrollStudentInCourse(
        int $userId,
        int $courseId,
        string $yearLevel,
        ?string $studentType,
        string $semester,
        array $documents = [],
    ): Enrollment|false|null
    {
        return $this->enrollmentService->enrollStudentInCourse(
            $userId,
            $courseId,
            $yearLevel,
            $studentType,
            $semester,
            $documents,
        );
    }

    public function getStudentEnrollments(int $userId): LengthAwarePaginator
    {
        return $this->enrollmentService->getStudentEnrollments($userId);
    }

    public function getStudentEnrollment(int $userId, int $enrollmentId): ?Enrollment
    {
        return $this->enrollmentService->getStudentEnrollment($userId, $enrollmentId);
    }

    public function updateStudentEnrollmentDocuments(int $userId, int $enrollmentId, array $documents): Enrollment|false|null
    {
        return $this->enrollmentService->updateStudentEnrollmentDocuments($userId, $enrollmentId, $documents);
    }

    public function removeStudentEnrollmentDocument(int $userId, int $enrollmentId, string $field): Enrollment|false|null
    {
        return $this->enrollmentService->removeStudentEnrollmentDocument($userId, $enrollmentId, $field);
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
}
