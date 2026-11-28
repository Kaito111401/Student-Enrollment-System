<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Http\Requests\UserRoleRequest;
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
            'users' => $this->studentService->paginateUsers(),
        ]);
    }

    public function show(Request $request, User $user): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json($user->load('student'))
            : redirect()->route('students.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, User $user): Response
    {
        return Inertia::render('admin-dashboard/student/edit', [
            'user' => $user,
            'student' => $user->load('student')->student,
            'canChangeRole' => ! $request->user()->is($user),
            'countries' => config('student_profile.countries'),
            'religions' => config('student_profile.religions'),
        ]);
    }

    public function update(StudentRequest $request, User $user): JsonResponse|RedirectResponse
    {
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

    public function updateRole(UserRoleRequest $request, User $user): RedirectResponse
    {
        $role = $request->validated('role');
        abort_if($request->user()->is($user) && $user->role !== $role, 403, 'You cannot change your own role.');

        $this->studentService->updateUserRole((int) $user->getKey(), $role);

        return redirect()
            ->route('students.index')
            ->with('success', 'User role updated successfully.');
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
