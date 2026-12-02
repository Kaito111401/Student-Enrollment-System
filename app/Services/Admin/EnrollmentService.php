<?php

namespace App\Services\Admin;

use App\Models\Enrollment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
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
    ): LengthAwarePaginator {
        return Enrollment::withStudentAndCourse()
            ->when($status !== null, fn ($query) => $query->withStatus($status))
            ->when($enrollmentId !== null, fn ($query) => $query->whereKey($enrollmentId))
            ->latest()
            ->paginate($perPage);
    }

    public function getAllEnrollments(): Collection
    {
        return Enrollment::withStudentAndCourse()->latest()->get();
    }

    public function getEnrollmentById(int $id): ?Enrollment
    {
        return Enrollment::withStudentAndCourse()->find($id);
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
        return Enrollment::withStudentAndCourse()
            ->forCourse($courseId)
            ->get();
    }

    public function getEnrollmentStatistics(): array
    {
        $counts = Enrollment::query()
            ->selectRaw('enrollment_status, COUNT(*) as aggregate')
            ->groupBy('enrollment_status')
            ->pluck('aggregate', 'enrollment_status');

        return [
            'total_enrollments' => (int) $counts->sum(),
            'approved_enrollments' => (int) $counts->get('Approved', 0),
            'cancelled_enrollments' => (int) $counts->get('Cancelled', 0),
            'pending_enrollments' => (int) $counts->get('Pending', 0),
        ];
    }

    public function getPendingCount(): int
    {
        return Enrollment::withStatus('Pending')->count();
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
