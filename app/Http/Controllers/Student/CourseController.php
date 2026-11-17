<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Student\StudentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function __construct(private readonly StudentService $studentService) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'student-dashboard/course/index',
            $this->studentService->getStudentCoursePageData($request->user()->id),
        );
    }
}
