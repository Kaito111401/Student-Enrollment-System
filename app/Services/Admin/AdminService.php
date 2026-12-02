<?php

namespace App\Services\Admin;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class AdminService
{
    public function getDashboardData(): array
    {
        $now = now();
        $trendStart = $now->copy()->startOfMonth()->subMonths(5);
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => 'strftime(\'%Y-%m\', created_at)',
            'mysql', 'mariadb' => 'DATE_FORMAT(created_at, \'%Y-%m\')',
            'pgsql' => 'TO_CHAR(created_at, \'YYYY-MM\')',
            'sqlsrv' => 'CONVERT(char(7), created_at, 126)',
            default => throw new \RuntimeException('Unsupported database driver for enrollment trend aggregation.'),
        };
        $monthlyCounts = Enrollment::createdBetween($trendStart, $now)
            ->selectRaw("$monthExpression as month_key, COUNT(*) as aggregate")
            ->groupByRaw($monthExpression)
            ->pluck('aggregate', 'month_key');

        $enrollmentTrend = collect(range(0, 5))
            ->map(function (int $offset) use ($trendStart, $monthlyCounts) {
                $month = $trendStart->copy()->addMonths($offset);

                return [
                    'label' => $month->format('M'),
                    'count' => (int) $monthlyCounts->get($month->format('Y-m'), 0),
                ];
            });

        $statusCounts = Enrollment::query()
            ->selectRaw('enrollment_status, COUNT(*) as aggregate')
            ->groupBy('enrollment_status')
            ->pluck('aggregate', 'enrollment_status');

        $recentEnrollments = Enrollment::recentForDashboard()
            ->get()
            ->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'studentName' => $enrollment->student?->full_name ?? 'Unknown student',
                'courseName' => $enrollment->course?->course_name ?? 'Course unavailable',
                'courseCode' => $enrollment->course?->course_code ?? '-',
                'status' => $enrollment->enrollment_status,
                'createdAt' => $enrollment->created_at?->toIso8601String(),
            ])
            ->values();

        return [
            'studentsCount' => Student::count(),
            'coursesCount' => Course::count(),
            'pendingCount' => (int) $statusCounts->get('Pending', 0),
            'approvedCount' => (int) $statusCounts->get('Approved', 0),
            'enrollmentTrend' => $enrollmentTrend,
            'recentEnrollments' => $recentEnrollments,
        ];
    }
}
