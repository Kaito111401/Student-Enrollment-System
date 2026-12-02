<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Student\StudentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function __construct(private readonly StudentService $studentService) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'school_year' => ['sometimes', 'nullable', 'string', 'regex:/^\d{4}-\d{4}$/', 'max:9'],
            'year_level' => ['sometimes', 'nullable', Rule::in(['1st Year', '2nd Year', '3rd Year', '4th Year'])],
            'semester' => ['sometimes', 'nullable', Rule::in(['1st Semester', '2nd Semester'])],
        ]);
        $filters = [
            'search' => trim($validated['search'] ?? ''),
            'school_year' => $validated['school_year'] ?? '',
            'year_level' => $validated['year_level'] ?? '',
            'semester' => $validated['semester'] ?? '',
        ];

        return Inertia::render(
            'student-dashboard/course/index',
            $this->studentService->getStudentCoursePageData($request->user()->id, $filters),
        );
    }
}
