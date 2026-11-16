<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\StudentController;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::pattern('student', '[0-9]+');

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return request()->user()->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('student.dashboard');
    })->name('dashboard');

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
        Route::get('courses', [StudentController::class, 'courses'])->name('courses.index');
        Route::post('courses/{course}/enroll', [StudentController::class, 'enroll'])->name('courses.enroll');
        Route::get('enrollments', [StudentController::class, 'enrollments'])->name('enrollments.index');
        Route::get('profile', fn () => redirect()->route('student.profile.edit'))->name('profile.legacy');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('admin/dashboard', function () {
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
        })->name('admin.dashboard');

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
