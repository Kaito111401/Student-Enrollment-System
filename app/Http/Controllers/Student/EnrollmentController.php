<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnrollmentRequest;
use App\Http\Requests\StudentEnrollmentDocumentsRequest;
use App\Models\Course;
use App\Services\Student\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    public function __construct(private readonly StudentService $studentService) {}

    public function index(Request $request): Response
    {
        return Inertia::render('student-dashboard/enrollment/enrollment', [
            'enrollments' => $this->studentService->getStudentEnrollments($request->user()->id),
        ]);
    }

    public function show(Request $request, int $enrollment): Response
    {
        $enrollment = $this->studentService->getStudentEnrollment(
            $request->user()->id,
            $enrollment,
        );

        abort_if($enrollment === null, 404);

        $documents = collect($this->documentLabels($enrollment->year_level, $enrollment->student_type))
            ->filter(fn (string $label, string $field) => filled($enrollment->{$field.'_path'}))
            ->map(fn (string $label, string $field) => [
                'field' => $field,
                'label' => $label,
                'url' => route('student.enrollments.document', [
                    'enrollment' => $enrollment->id,
                    'document' => $field,
                ], absolute: false),
                'filename' => basename((string) $enrollment->{$field.'_path'}),
                'isImage' => $field === 'picture_2x2',
            ])
            ->values();

        return Inertia::render('student-dashboard/enrollment/show', [
            'enrollment' => $enrollment,
            'documents' => $documents,
        ]);
    }

    public function updateDocuments(StudentEnrollmentDocumentsRequest $request, int $enrollment): RedirectResponse
    {
        $updated = $this->studentService->updateStudentEnrollmentDocuments(
            $request->user()->id,
            $enrollment,
            $request->validated(),
        );

        abort_if($updated === null, 404);
        abort_if($updated === false, 409, 'This enrollment is no longer accepting document changes.');

        return redirect()
            ->route('student.enrollments.show', $enrollment)
            ->with('success', 'Your replacement documents have been submitted for review.');
    }

    public function removeDocument(Request $request, int $enrollment, string $document): RedirectResponse
    {
        $currentEnrollment = $this->studentService->getStudentEnrollment(
            $request->user()->id,
            $enrollment,
        );

        abort_if($currentEnrollment === null, 404);

        $allowedDocuments = $currentEnrollment->student_type === 'Continuing'
            ? ['picture_2x2']
            : ($currentEnrollment->year_level === '1st Year' || $currentEnrollment->student_type === 'Transferee'
                ? ['document_1', 'document_2', 'document_3', 'picture_2x2']
                : ['document_1', 'document_2', 'picture_2x2']);

        abort_unless(in_array($document, $allowedDocuments, true), 404);
        abort_unless(
            $currentEnrollment->enrollment_status === 'Pending',
            409,
            'Documents can only be removed while the enrollment is pending.',
        );

        $updated = $this->studentService->removeStudentEnrollmentDocument(
            $request->user()->id,
            $enrollment,
            $document,
        );

        abort_if($updated === null, 404);
        abort_if($updated === false, 409, 'This document is no longer available to remove.');

        return redirect()
            ->route('student.enrollments.show', $enrollment)
            ->with('success', 'The upload was removed. You can now submit a replacement.');
    }

    public function document(Request $request, int $enrollment, string $document)
    {
        $enrollment = $this->studentService->getStudentEnrollment(
            $request->user()->id,
            $enrollment,
        );

        abort_if($enrollment === null, 404);

        $field = in_array($document, ['document_1', 'document_2', 'document_3', 'picture_2x2'], true)
            ? $document.'_path'
            : null;

        abort_if($field === null, 404);

        $path = $enrollment->{$field};
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        $disk = Storage::disk('local');

        return response()->file($disk->path($path), [
            'Content-Type' => $disk->mimeType($path) ?: ($document === 'picture_2x2' ? 'image/jpeg' : 'application/pdf'),
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function create(Request $request, Course $course): Response|RedirectResponse
    {
        if (! $this->studentService->getStudentForUser($request->user()->id)) {
            return redirect()
                ->route('student.profile.edit')
                ->with('error', 'Set up your student profile before enrolling in a course.');
        }

        if (! $this->hasAcademicDetails($course)) {
            return redirect()
                ->route('student.courses.index')
                ->with('error', 'This course is not available for enrollment until an administrator sets its academic details.');
        }

        $validated = $request->validate([
            'semester' => ['sometimes', 'nullable', Rule::in(['1st Semester', '2nd Semester'])],
        ]);

        return Inertia::render('student-dashboard/enrollment/create', [
            'course' => $course,
            'semester' => $validated['semester'] ?? '',
        ]);
    }

    public function store(EnrollmentRequest $request, Course $course): RedirectResponse
    {
        if (! $this->studentService->getStudentForUser($request->user()->id)) {
            return redirect()
                ->route('student.profile.edit')
                ->with('error', 'Set up your student profile before enrolling in a course.');
        }

        $yearLevel = $course->year_level;

        if (! \is_string($yearLevel) || ! $this->hasAcademicDetails($course)) {
            return redirect()
                ->route('student.courses.index')
                ->with('error', 'This course is not available for enrollment until an administrator sets its academic details.');
        }

        $validated = $request->validated();

        $enrollment = $this->studentService->enrollStudentInCourse(
            $request->user()->id,
            (int) $course->getKey(),
            $yearLevel,
            $validated['student_type'] ?? null,
            $validated['semester'],
            [
                'document_1' => $validated['document_1'] ?? null,
                'document_2' => $validated['document_2'] ?? null,
                'document_3' => $validated['document_3'] ?? null,
                'picture_2x2' => $validated['picture_2x2'],
            ],
        );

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

    private function hasAcademicDetails(Course $course): bool
    {
        return \is_string($course->year_level)
            && \is_string($course->section)
            && \is_string($course->school_year);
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
}
