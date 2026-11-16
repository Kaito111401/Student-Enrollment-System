<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Models\Student;
use App\Services\Admin\StudentService;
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
}
