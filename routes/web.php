<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\EnrollmentController as StudentEnrollmentController;
use App\Http\Controllers\Student\FeedbackController as StudentFeedbackController;
use App\Http\Controllers\Student\StudentController as StudentPortalController;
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
        Route::get('dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('about', fn () => Inertia::render('student-dashboard/about'))->name('about');
        Route::get('feedback', [StudentFeedbackController::class, 'create'])->name('feedback.create');
        Route::post('feedback', [StudentFeedbackController::class, 'store'])->name('feedback.store');
        Route::get('courses', [StudentCourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}/enroll', [StudentEnrollmentController::class, 'create'])->name('courses.enroll.create');
        Route::post('courses/{course}/enroll', [StudentEnrollmentController::class, 'store'])->name('courses.enroll');
        Route::get('enrollments', [StudentEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('enrollments/{enrollment}', [StudentEnrollmentController::class, 'show'])->name('enrollments.show');
        Route::post('enrollments/{enrollment}/documents', [StudentEnrollmentController::class, 'updateDocuments'])->name('enrollments.documents.update');
        Route::delete('enrollments/{enrollment}/documents/{document}', [StudentEnrollmentController::class, 'removeDocument'])->name('enrollments.documents.remove');
        Route::get('enrollments/{enrollment}/documents/{document}', [StudentEnrollmentController::class, 'document'])->name('enrollments.document');
        Route::get('profile', fn () => redirect()->route('student.profile.edit'))->name('profile.legacy');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');

        Route::resource('courses', CourseController::class);
        Route::resource('enrollments', EnrollmentController::class);
        Route::get('enrollments/{enrollment}/documents/{document}', [EnrollmentController::class, 'document'])->name('enrollments.document');
        Route::post('enrollments/{enrollment}/review', [EnrollmentController::class, 'review'])->name('enrollments.review');
        Route::get('feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');
        Route::get('feedback/trash', [AdminFeedbackController::class, 'trash'])->name('feedback.trash');
        Route::patch('feedback/{feedback}/restore', [AdminFeedbackController::class, 'restore'])->name('feedback.restore');
        Route::delete('feedback/{feedback}', [AdminFeedbackController::class, 'destroy'])->name('feedback.destroy');
        Route::patch('users/{user}/role', [AdminStudentController::class, 'updateRole'])->name('students.role.update');
        Route::resource('users', AdminStudentController::class)->except(['create', 'store'])->names([
            'index' => 'students.index',
            'show' => 'students.show',
            'edit' => 'students.edit',
            'update' => 'students.update',
            'destroy' => 'students.destroy',
        ]);
    });

});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
