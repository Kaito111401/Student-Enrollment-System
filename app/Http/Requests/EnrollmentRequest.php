<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\Student;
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
        $routeCourse = $this->route('course');
        $course = $routeCourse instanceof Course ? $routeCourse : Course::query()->find($routeCourse);
        $hasStudentProfile = $isStudentEnrollment
            && Student::forUser($this->user()->id)->exists();
        $rules = [
            'student_id' => $isStudentEnrollment
                ? ['missing']
                : [$required, 'integer', 'exists:students,id'],
            'course_id' => $isStudentEnrollment
                ? ['missing']
                : [$required, 'integer', 'exists:courses,id'],
            'enrollment_date' => $isStudentEnrollment
                ? ['missing']
                : [$required, 'date'],
            'semester' => $hasStudentProfile
                ? ['required', 'string', Rule::in(['1st Semester', '2nd Semester'])]
                : ['sometimes', 'nullable', 'string', Rule::in(['1st Semester', '2nd Semester'])],
            'enrollment_status' => $isStudentEnrollment
                ? ['missing']
                : [$statusRequired, Rule::in(['Pending', 'Approved', 'Cancelled'])],
        ];

        if ($hasStudentProfile) {
            $isFirstYear = $course?->year_level === '1st Year';
            $studentType = $this->input('student_type');
            $requiresAcademicDocuments = in_array($studentType, ['Freshman', 'Transferee'], true);
            $documentRules = ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:10240'];

            $rules['student_type'] = $isFirstYear
                ? ['required', 'string', Rule::in(['Freshman', 'Transferee'])]
                : ['required', 'string', Rule::in(['Transferee', 'Continuing'])];
            $rules['document_1'] = $requiresAcademicDocuments ? $documentRules : ['prohibited'];
            $rules['document_2'] = $requiresAcademicDocuments ? $documentRules : ['prohibited'];
            $rules['document_3'] = $requiresAcademicDocuments ? $documentRules : ['prohibited'];
            $rules['picture_2x2'] = ['required', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:10240'];
        }

        return $rules;
    }
}
