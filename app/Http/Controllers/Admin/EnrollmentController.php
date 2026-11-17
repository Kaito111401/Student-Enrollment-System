<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnrollmentRequest;
use App\Http\Requests\EnrollmentReviewRequest;
use App\Models\Enrollment;
use App\Services\Admin\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentService $enrollmentService) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['Pending', 'All'])],
            'enrollment_id' => ['sometimes', 'integer', 'min:1'],
        ]);
        $status = ($validated['status'] ?? 'Pending') === 'All' ? null : 'Pending';
        $enrollmentId = isset($validated['enrollment_id']) ? (int) $validated['enrollment_id'] : null;
        $enrollments = $this->enrollmentService->paginateEnrollments(status: $status, enrollmentId: $enrollmentId);
        $pendingCount = $this->enrollmentService->getEnrollmentStatistics()['pending_enrollments'];

        return request()->expectsJson()
            ? response()->json($enrollments)
            : Inertia::render('admin-dashboard/enrollment/index', [
                'enrollments' => $enrollments,
                'statusFilter' => $status ?? 'All',
                'pendingCount' => $pendingCount,
                'selectedEnrollmentId' => $enrollmentId,
            ]);
    }

    public function review(EnrollmentReviewRequest $request, int $enrollment)
    {
        $data = $request->validated();
        $result = $this->enrollmentService->reviewEnrollment(
            $enrollment,
            $data['action'],
            $data['note'] ?? null,
        );

        abort_if($result === null, 404);
        abort_if($result === false, 409, 'Only pending enrollments can be reviewed.');

        $message = match ($data['action']) {
            'approve' => 'Enrollment approved.',
            'decline' => 'Enrollment declined.',
            default => 'Modification request sent to the student.',
        };

        return redirect()
            ->route('enrollments.index')
            ->with('success', $message);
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
