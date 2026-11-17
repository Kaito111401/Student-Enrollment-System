<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Models\User;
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
            'users' => $this->studentService->paginateStudentUsers(),
        ]);
    }

    public function show(Request $request, User $user): JsonResponse|RedirectResponse
    {
        abort_unless($user->role === 'student', 404);

        return $request->expectsJson()
            ? response()->json($user->load('student'))
            : redirect()->route('students.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): Response
    {
        abort_unless($user->role === 'student', 404);

        return Inertia::render('admin-dashboard/student/edit', [
            'user' => $user,
            'student' => $user->load('student')->student,
        ]);
    }

    public function update(StudentRequest $request, User $user): JsonResponse|RedirectResponse
    {
        abort_unless($user->role === 'student', 404);

        $student = $this->studentService->saveStudentProfileForUser(
            (int) $user->getKey(),
            $request->validated(),
        );

        if ($request->expectsJson()) {
            return response()->json($student->fresh());
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student profile saved successfully.');
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse|HttpResponse
    {
        abort_unless($user->role === 'student', 404);
        abort_unless($this->studentService->deleteStudentUser((int) $user->getKey()), 404);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'User account and associated profile deleted successfully.');
    }
}
