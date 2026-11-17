<?php

namespace App\Services\Admin;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    private const SANITIZED_TEXT_FIELDS = [
        'enrollment_status',
    ];

    public function createEnrollment(array $data): Enrollment
    {
        $data = $this->sanitizeTextFields($data);

        return DB::transaction(function () use ($data) {
            return Enrollment::create($data)->load(['student', 'course']);
        });
    }

    public function paginateEnrollments(
        int $perPage = 10,
        ?string $status = null,
        ?int $enrollmentId = null,
    ): LengthAwarePaginator
    {
        return Enrollment::with(['student', 'course'])
            ->when($status !== null, fn ($query) => $query->where('enrollment_status', $status))
            ->when($enrollmentId !== null, fn ($query) => $query->whereKey($enrollmentId))
            ->latest()
            ->paginate($perPage);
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

        $data = $this->sanitizeTextFields($data);
        $enrollment->fill($data);
        $enrollment->save();

        return $enrollment->fresh(['student', 'course']);
    }

    public function reviewEnrollment(int $id, string $action, ?string $note): Enrollment|false|null
    {
        return DB::transaction(function () use ($id, $action, $note): Enrollment|false|null {
            $enrollment = Enrollment::query()->lockForUpdate()->find($id);

            if (! $enrollment) {
                return null;
            }

            if ($enrollment->enrollment_status !== 'Pending') {
                return false;
            }

            if ($action === 'approve') {
                $enrollment->enrollment_status = 'Approved';
                $enrollment->review_note = null;
            } elseif ($action === 'decline') {
                $enrollment->enrollment_status = 'Cancelled';
                $enrollment->review_note = null;
            } else {
                $enrollment->review_note = trim(strip_tags((string) $note));
            }

            $enrollment->save();

            return $enrollment->fresh(['student', 'course']);
        });
    }

    public function deleteEnrollment(int $id): bool
    {
        $enrollment = Enrollment::find($id);

        return $enrollment ? $enrollment->delete() : false;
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
