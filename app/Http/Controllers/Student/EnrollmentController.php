<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Student\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    public function __construct(private readonly StudentService $studentService) {}

    public function index(Request $request): Response
    {
        return Inertia::render('student-dashboard/enrollment/enrollment', [
            'enrollments' => $this->studentService->getStudentEnrollments($request->user()->id),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        $enrollment = $this->studentService->enrollStudentInCourse(
            $request->user()->id,
            (int) $course->getKey(),
        );

        if ($enrollment === null) {
            return redirect()
                ->route('student.profile.edit')
                ->with('error', 'Set up your student profile before enrolling in a course.');
        }

        if ($enrollment === false) {
            return redirect()
                ->route('student.courses.index')
                ->with('error', 'You already have an active enrollment for this course.');
        }

        return redirect()
            ->route('student.enrollments.index')
            ->with('success', 'Your enrollment request has been submitted.');
    }
}
