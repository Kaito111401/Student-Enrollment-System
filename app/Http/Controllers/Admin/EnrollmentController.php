<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnrollmentRequest;
use App\Models\Enrollment;
use App\Services\Admin\EnrollmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentService $enrollmentService) {}

    public function index()
    {
        $enrollments = $this->enrollmentService->paginateEnrollments();

        return request()->expectsJson()
            ? response()->json($enrollments)
            : Inertia::render('admin-dashboard/enrollment/index', [
                'enrollments' => $enrollments,
            ]);
    }

    public function create()
    {
        return redirect()->route('enrollments.index');
    }

    public function store(EnrollmentRequest $request)
    {
        $enrollment = $this->enrollmentService->createEnrollment($request->validated());

        if ($request->expectsJson()) {
            return response()->json($enrollment, 201);
        }

        return redirect()
            ->route('enrollments.index')
            ->with('success', 'Enrollment created successfully.');
    }

    public function show(Request $request, Enrollment $enrollment)
    {
        if (! $request->expectsJson()) {
            return redirect()->route('enrollments.index');
        }

        $enrollment = $this->enrollmentService->getEnrollmentById((int) $enrollment->getKey());

        abort_if($enrollment === null, 404);

        return response()->json($enrollment);
    }

    public function edit(Enrollment $enrollment)
    {
        return redirect()->route('enrollments.index');
    }

    public function update(EnrollmentRequest $request, Enrollment $enrollment)
    {
        $enrollment = $this->enrollmentService->updateEnrollment(
            (int) $enrollment->getKey(),
            $request->validated(),
        );

        abort_if($enrollment === null, 404);

        if ($request->expectsJson()) {
            return response()->json($enrollment);
        }

        return redirect()
            ->route('enrollments.index')
            ->with('success', 'Enrollment updated successfully.');
    }

    public function destroy(Request $request, Enrollment $enrollment)
    {
        abort_unless(
            $this->enrollmentService->deleteEnrollment((int) $enrollment->getKey()),
            404,
        );

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('enrollments.index')
            ->with('success', 'Enrollment deleted successfully.');
    }
}
