<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentProfileRequest;
use App\Http\Requests\StudentRequest;
use App\Models\Course;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(private readonly StudentService $studentService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('admin-dashboard/student/index', [
            'students' => $this->studentService->paginateStudents(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('admin-dashboard/student/create', $this->studentService->getCreateFormOptions());
    }

    public function store(StudentRequest $request): RedirectResponse|JsonResponse
    {
        $student = $this->studentService->createStudent($request->validated());

        if ($request->expectsJson()) {
            return response()->json($student, 201);
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student created successfully.');
    }

    public function show(Request $request, Student $student): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json($student)
            : redirect()->route('students.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student): Response
    {
        return Inertia::render('admin-dashboard/student/edit', [
            'student' => $student,
            'courses' => $this->studentService->getStudentFormCourses(),
        ]);
    }

    public function update(StudentRequest $request, Student $student): JsonResponse|RedirectResponse
    {
        $student = $this->studentService->updateStudent((int) $student->getKey(), $request->validated());

        abort_if($student === null, 404);

        if ($request->expectsJson()) {
            return response()->json($student->fresh());
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student information updated successfully.');
    }

    public function destroy(Request $request, Student $student): JsonResponse|RedirectResponse|HttpResponse
    {
        abort_unless($this->studentService->deleteStudent((int) $student->getKey()), 404);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully.');
    }

    public function dashboard(Request $request): Response
    {
        return Inertia::render(
            'student-dashboard/dashboard',
            $this->studentService->getStudentDashboardData($request->user()->id),
        );
    }

    public function courses(Request $request): Response
    {
        return Inertia::render(
            'student-dashboard/course/index',
            $this->studentService->getStudentCoursePageData($request->user()->id),
        );
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        $enrollment = $this->studentService->enrollStudentInCourse($request->user()->id, (int) $course->getKey());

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

    public function enrollments(Request $request): Response
    {
        return Inertia::render('student-dashboard/enrollment/enrollment', [
            'enrollments' => $this->studentService->getStudentEnrollments($request->user()->id),
        ]);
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
