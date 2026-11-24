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
        $isStudentEnrollment = $this->isMethod('post') && $this->route('course') !== null;
        $required = $this->isMethod('patch') || $isStudentEnrollment ? 'sometimes' : 'required';
        $statusRequired = $this->isMethod('post') || $this->isMethod('patch')
            ? 'sometimes'
            : $required;
        $firstYearDocumentRules = $this->input('year_level') === '1st Year'
            ? ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240']
            : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240'];

        $rules = [
            'student_id' => [$required, 'integer', 'exists:students,id'],
            'course_id' => [$required, 'integer', 'exists:courses,id'],
            'enrollment_date' => [$required, 'date'],
            'enrollment_status' => [
                $statusRequired,
                Rule::in(['Pending', 'Approved', 'Cancelled']),
            ],
        ];

        if ($isStudentEnrollment) {
            $rules['year_level'] = ['required', 'string', Rule::in(['1st Year', '2nd Year', '3rd Year', '4th Year'])];
            $rules['document_1'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240'];
            $rules['document_2'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240'];
            $rules['document_3'] = $firstYearDocumentRules;
        }

        return $rules;
    }
}
