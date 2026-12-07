<?php

namespace App\Services\Student;

use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EnrollmentService
{
    public function getDashboardData(?Student $student): array
    {
        $recentEnrollments = $student
            ? $student->enrollments()->recentForStudentDashboard()->get()
            : collect();
        $currentCourses = $student
            ? $student->enrollments()->currentForStudentDashboard()->get()
            : collect();
        $enrollmentCounts = $student
            ? $student->enrollments()
                ->selectRaw(
                    'COUNT(DISTINCT CASE WHEN enrollment_status = ? THEN course_id END) as current_course_count, COALESCE(SUM(CASE WHEN enrollment_status = ? THEN 1 ELSE 0 END), 0) as pending_count',
                    ['Approved', 'Pending'],
                )
                ->first()
            : null;

        return [
            'currentCourseCount' => (int) ($enrollmentCounts?->current_course_count ?? 0),
            'pendingCount' => (int) ($enrollmentCounts?->pending_count ?? 0),
            'currentCourses' => $currentCourses->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'code' => $enrollment->course?->course_code,
                'section' => $enrollment->course?->section,
                'name' => $enrollment->course?->course_name ?? 'Course unavailable',
                'units' => $enrollment->course?->units,
                'yearLevel' => $enrollment->course?->year_level,
                'semester' => $enrollment->semester,
                'schoolYear' => $enrollment->course?->school_year,
            ])->values(),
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
                ->active()
                ->get(['course_id', 'semester', 'enrollment_status'])
                ->mapWithKeys(fn (Enrollment $enrollment): array => [
                    $enrollment->course_id.':'.($enrollment->semester ?? '') => $enrollment->enrollment_status,
                ])
            : collect();
    }

    public function enrollStudentInCourse(
        int $userId,
        int $courseId,
        string $yearLevel,
        ?string $studentType,
        string $semester,
        array $documents = [],
    ): Enrollment|false|null {
        return DB::transaction(function () use ($userId, $courseId, $yearLevel, $studentType, $semester, $documents): Enrollment|false|null {
            $student = Student::forUser($userId)->lockForUpdate()->first();

            if (! $student) {
                return null;
            }

            $alreadyEnrolled = $student->enrollments()
                ->forCourse($courseId)
                ->active()
                ->where('semester', $semester)
                ->exists();

            if ($alreadyEnrolled) {
                return false;
            }

            $documentPaths = [];

            foreach ($documents as $field => $document) {
                if (! $document) {
                    continue;
                }

                $extension = $document->getClientOriginalExtension();
                $filename = Str::uuid().'-'.$field.'.'.$extension;
                $documentPaths[$field.'_path'] = $document->storeAs(
                    'enrollment-documents/'.$student->getKey(),
                    $filename,
                    'local',
                );
            }

            return $student->enrollments()->create([
                'course_id' => $courseId,
                'enrollment_date' => now(),
                'year_level' => $yearLevel,
                'student_type' => $studentType,
                'semester' => $semester,
                'document_1_path' => $documentPaths['document_1_path'] ?? null,
                'document_2_path' => $documentPaths['document_2_path'] ?? null,
                'document_3_path' => $documentPaths['document_3_path'] ?? null,
                'picture_2x2_path' => $documentPaths['picture_2x2_path'] ?? null,
            ]);
        });
    }

    public function getStudentEnrollments(int $userId): LengthAwarePaginator
    {
        return Enrollment::forStudentUser($userId)
            ->withCourseSummary()
            ->latest()
            ->paginate(10);
    }

    public function getStudentEnrollment(int $userId, int $enrollmentId): ?Enrollment
    {
        return Enrollment::forStudentUser($userId)
            ->withStudentAndCourse()
            ->find($enrollmentId);
    }

    public function updateStudentEnrollmentDocuments(int $userId, int $enrollmentId, array $documents): Enrollment|false|null
    {
        $result = DB::transaction(function () use ($userId, $enrollmentId, $documents): array|false|null {
            $enrollment = Enrollment::forStudentUser($userId)
                ->lockForUpdate()
                ->find($enrollmentId);

            if (! $enrollment) {
                return null;
            }

            if ($enrollment->enrollment_status !== 'Pending') {
                return false;
            }

            $newPaths = [];
            $oldPaths = [];

            foreach ($documents as $field => $document) {
                if (! $document) {
                    continue;
                }

                $pathField = $field.'_path';
                $oldPath = $enrollment->{$pathField};
                $path = $document->storeAs(
                    'enrollment-documents/'.$enrollment->student_id,
                    Str::uuid().'-'.$field.'.'.$document->getClientOriginalExtension(),
                    'local',
                );

                if (! is_string($path)) {
                    throw new \RuntimeException('Unable to store the replacement enrollment document.');
                }

                $newPaths[$pathField] = $path;

                if ($oldPath) {
                    $oldPaths[] = $oldPath;
                }
            }

            $enrollment->fill($newPaths);
            $enrollment->review_note = null;
            $enrollment->save();

            return [
                'enrollment' => $enrollment->fresh(['student', 'course']),
                'oldPaths' => $oldPaths,
            ];
        });

        if ($result === null || $result === false) {
            return $result;
        }

        if ($result['oldPaths'] && ! Storage::disk('local')->delete($result['oldPaths'])) {
            logger()->warning('Unable to remove replaced enrollment uploads.', [
                'enrollment_id' => $enrollmentId,
            ]);
        }

        return $result['enrollment'];
    }

    public function removeStudentEnrollmentDocument(int $userId, int $enrollmentId, string $field): Enrollment|false|null
    {
        $result = DB::transaction(function () use ($userId, $enrollmentId, $field): array|false|null {
            $enrollment = Enrollment::forStudentUser($userId)
                ->lockForUpdate()
                ->find($enrollmentId);

            if (! $enrollment) {
                return null;
            }

            if ($enrollment->enrollment_status !== 'Pending') {
                return false;
            }

            $pathField = $field.'_path';
            $path = $enrollment->{$pathField};

            if (! $path) {
                return false;
            }

            $enrollment->{$pathField} = null;
            $enrollment->save();

            return [
                'enrollment' => $enrollment->fresh(['student', 'course']),
                'path' => $path,
            ];
        });

        if ($result === null || $result === false) {
            return $result;
        }

        if (! Storage::disk('local')->delete($result['path'])) {
            logger()->warning('Unable to remove a student enrollment document from storage.', [
                'enrollment_id' => $enrollmentId,
                'upload' => $field,
            ]);
        }

        return $result['enrollment'];
    }

    public function getEnrollmentsByStudentId(int $studentId): Collection
    {
        return Enrollment::withStudentAndCourse()
            ->forStudent($studentId)
            ->get();
    }
}


// add sanitiziation 