<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentProfileRequest;
use App\Services\Student\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(private readonly StudentService $studentService) {}

    public function dashboard(Request $request): Response
    {
        return Inertia::render(
            'student-dashboard/dashboard',
            $this->studentService->getStudentDashboardData($request->user()->id),
        );
    }

    public function editProfile(Request $request): Response
    {
        return Inertia::render(
            'student-dashboard/profile',
            $this->studentService->getStudentProfileFormData($request->user()->id),
        );
    }

    public function updateProfile(StudentProfileRequest $request): RedirectResponse
    {
        $this->studentService->saveStudentProfile($request->user()->id, $request->validated());

        return redirect()
            ->route('student.profile.edit')
            ->with('success', 'Your student profile has been saved.');
    }
}
