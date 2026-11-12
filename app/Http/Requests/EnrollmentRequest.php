<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';
        $statusRequired = $this->isMethod('post') || $this->isMethod('patch')
            ? 'sometimes'
            : $required;

        return [
            'student_id' => [$required, 'integer', 'exists:students,id'],
            'course_id' => [$required, 'integer', 'exists:courses,id'],
            'enrollment_date' => [$required, 'date'],
            'enrollment_status' => [
                $statusRequired,
                Rule::in(['Pending', 'Approved', 'Cancelled']),
            ],
        ];
    }
}
