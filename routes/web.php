<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\StudentController;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        if (request()->user()->role !== 'admin') {
            return Inertia::render('student-dashboard/dashboard');
        }

        $now = now();
        $trendStart = $now->copy()->startOfMonth()->subMonths(5);
        $monthlyCounts = Enrollment::query()
            ->whereBetween('created_at', [$trendStart, $now])
            ->get(['created_at'])
            ->countBy(fn (Enrollment $enrollment) => $enrollment->created_at->format('Y-m'));

        $enrollmentTrend = collect(range(0, 5))
            ->map(function (int $offset) use ($trendStart, $monthlyCounts) {
                $month = $trendStart->copy()->addMonths($offset);

                return [
                    'label' => $month->format('M'),
                    'count' => $monthlyCounts->get($month->format('Y-m'), 0),
                ];
            });

        $recentEnrollments = Enrollment::query()
            ->with([
                'student:id,student_firstname,student_middlename,student_lastname',
                'course:id,course_code,course_name',
            ])
            ->latest()
            ->take(6)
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

        return Inertia::render('admin-dashboard/dashboard', [
            'studentsCount' => Student::count(),
            'coursesCount' => Course::count(),
            'pendingCount' => Enrollment::where('enrollment_status', 'Pending')->count(),
            'approvedCount' => Enrollment::where('enrollment_status', 'Approved')->count(),
            'enrollmentTrend' => $enrollmentTrend,
            'recentEnrollments' => $recentEnrollments,
        ]);
    })->name('dashboard');

    Route::middleware('role:admin')->group(function () {
        Route::resource('courses', CourseController::class);
        Route::resource('enrollments', EnrollmentController::class);
        Route::resource('student', StudentController::class)->names([
            'index' => 'students.index',
            'create' => 'students.create',
            'store' => 'students.store',
            'show' => 'students.show',
            'edit' => 'students.edit',
            'update' => 'students.update',
            'destroy' => 'students.destroy',
        ]);
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
