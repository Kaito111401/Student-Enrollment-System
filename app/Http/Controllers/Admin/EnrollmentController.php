<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnrollmentIndexRequest;
use App\Http\Requests\EnrollmentRequest;
use App\Http\Requests\EnrollmentReviewRequest;
use App\Models\Enrollment;
use App\Services\Admin\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentService $enrollmentService) {}

    public function index(EnrollmentIndexRequest $request)
    {
        $validated = $request->validated();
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
            ->route('enrollments.show', $enrollment)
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
        $enrollment = $this->enrollmentService->getEnrollmentById((int) $enrollment->getKey());

        abort_if($enrollment === null, 404);

        if ($request->expectsJson()) {
            return response()->json($enrollment);
        }

        $documentLabels = $this->documentLabels($enrollment->year_level, $enrollment->student_type);

        $documents = collect($documentLabels)
            ->filter(fn (string $label, string $field) => filled($enrollment->{$field.'_path'}))
            ->map(fn (string $label, string $field) => [
                'label' => $label,
                'url' => route('enrollments.document', [
                    'enrollment' => $enrollment->id,
                    'document' => $field,
                ], absolute: false),
                'filename' => basename((string) $enrollment->{$field.'_path'}),
                'isImage' => $field === 'picture_2x2',
            ])
            ->values();

        return Inertia::render('admin-dashboard/enrollment/show', [
            'enrollment' => $enrollment,
            'documents' => $documents,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function documentLabels(?string $yearLevel, ?string $studentType): array
    {
        if ($studentType === 'Transferee') {
            return [
                'document_1' => 'Official Transcript of Records (TOR) / Certified Copy of Grades',
                'document_2' => 'Honorable Dismissal / Certificate of Transfer Credentials',
                'document_3' => 'Certificate of Good Moral Character',
                'picture_2x2' => '2x2 Picture',
            ];
        }

        if ($yearLevel === '1st Year' && ($studentType === 'Freshman' || $studentType === null)) {
            return [
                'document_1' => 'Form 137 / Senior High Report Card',
                'document_2' => 'Birth Certificate',
                'document_3' => 'Certificate of Good Moral Character',
                'picture_2x2' => '2x2 Picture',
            ];
        }

        if ($studentType === 'Continuing') {
            return ['picture_2x2' => '2x2 Picture'];
        }

        return [
            'document_1' => 'Document 1',
            'document_2' => 'Document 2',
            'picture_2x2' => '2x2 Picture',
        ];
    }

    public function document(Enrollment $enrollment, string $document)
    {
        $field = in_array($document, ['document_1', 'document_2', 'document_3', 'picture_2x2'], true)
            ? $document.'_path'
            : null;

        abort_if($field === null, 404);

        $path = $enrollment->{$field};
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        $disk = Storage::disk('local');

        return response()->file($disk->path($path), [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
