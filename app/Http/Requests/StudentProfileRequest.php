<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    public function rules(): array
    {
        $student = Student::forUser($this->user()->id)->first();
        $latestBirthdate = today()->subYears(18)->toDateString();

        return [
            'student_firstname' => ['required', 'string', 'max:16'],
            'student_middlename' => ['nullable', 'string', 'max:24'],
            'student_lastname' => ['required', 'string', 'max:16'],
            'student_email' => [
                'required',
                'email',
                'max:50',
                Rule::unique('students', 'student_email')->ignore($student?->id),
            ],
            'student_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+63(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{10}$/'],
            'student_address' => ['required', 'string', 'max:255'],
            'student_gender' => ['required', 'string', Rule::in(['Male', 'Female'])],
            'student_birthdate' => ['required', 'date', 'before_or_equal:'.$latestBirthdate],
            'student_nationality' => ['required', 'string', 'max:16'],
            'student_religion' => ['nullable', 'string', 'max:16'],
            'student_guardian_name' => ['required', 'string', 'max:32'],
            'student_guardian_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+63(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{10}$/'],
            'student_guardian_address' => ['required', 'string', 'max:255'],
            'student_program' => ['nullable', 'string', 'max:255', 'exists:courses,course_code'],
            'student_year' => ['nullable', 'string', Rule::in(['1st Year', '2nd Year', '3rd Year', '4th Year'])],
        ];
    }

    public function messages(): array
    {
        return [
            'student_birthdate.before_or_equal' => 'You must be at least 18 years old.',
        ];
    }
}
