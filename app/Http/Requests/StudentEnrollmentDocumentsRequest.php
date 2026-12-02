<?php

namespace App\Http\Requests;

use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;

class StudentEnrollmentDocumentsRequest extends FormRequest
{
    private ?Enrollment $enrollment = null;

    public function authorize(): bool
    {
        if ($this->user()?->role !== 'student') {
            return false;
        }

        $this->enrollment = Enrollment::forStudentUser($this->user()->id)
            ->find($this->route('enrollment'));

        abort_if($this->enrollment === null, 404);
        abort_unless(
            $this->enrollment->enrollment_status === 'Pending',
            409,
            'Documents can only be changed while the enrollment is pending.',
        );

        return true;
    }

    public function rules(): array
    {
        $documentRules = ['nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:10240'];
        $pictureRules = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:10240'];
        $isContinuing = $this->enrollment?->student_type === 'Continuing';
        $requiresThirdDocument = in_array($this->enrollment?->student_type, ['Freshman', 'Transferee'], true)
            || ($this->enrollment?->year_level === '1st Year' && $this->enrollment?->student_type === null);

        return [
            'document_1' => $isContinuing
                ? ['prohibited']
                : ['required_without_all:document_2,document_3,picture_2x2', ...$documentRules],
            'document_2' => $isContinuing
                ? ['prohibited']
                : ['required_without_all:document_1,document_3,picture_2x2', ...$documentRules],
            'document_3' => $requiresThirdDocument
                ? ['required_without_all:document_1,document_2,picture_2x2', ...$documentRules]
                : ['prohibited'],
            'picture_2x2' => $isContinuing
                ? ['required', ...$pictureRules]
                : ['required_without_all:document_1,document_2,document_3', ...$pictureRules],
        ];
    }
}
