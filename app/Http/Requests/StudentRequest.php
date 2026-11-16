<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    private const TEXT_FIELDS = [
        'student_firstname',
        'student_middlename',
        'student_lastname',
        'student_email',
        'student_phone',
        'student_address',
        'student_gender',
        'student_nationality',
        'student_religion',
        'student_guardian_name',
        'student_guardian_phone',
        'student_guardian_address',
        'student_program',
        'student_year',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitized = [];

        foreach (self::TEXT_FIELDS as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $sanitized[$field] = trim(strip_tags($value));
            }
        }

        $this->merge($sanitized);
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';
        $latestBirthdate = today()->subYears(18)->toDateString();

        return [
            'user_id' => [
                $this->isMethod('post') ? 'required' : 'sometimes',
                'integer',
                'exists:users,id',
                Rule::unique('students', 'user_id')->ignore($this->route('student')),
            ],
            'student_firstname' => [$required, 'string', 'max:16'],
            'student_middlename' => ['nullable', 'string', 'max:24'],
            'student_lastname' => [$required, 'string', 'max:16'],
            'student_email' => [
                $required,
                'email',
                'max:50',
                Rule::unique('students', 'student_email')->ignore($this->route('student')),
            ],
            'student_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+63(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{10}$/'],
            'student_address' => [$required, 'string', 'max:255'],
            'student_gender' => [$required, 'string', Rule::in(['Male', 'Female'])],
            'student_birthdate' => [$required, 'date', 'before_or_equal:'.$latestBirthdate],
            'student_nationality' => [$required, 'string', 'max:16'],
            'student_religion' => ['nullable', 'string', 'max:16'],
            'student_guardian_name' => [$required, 'string', 'max:32'],
            'student_guardian_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+63(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{10}$/'],
            'student_guardian_address' => [$required, 'string', 'max:255'],
            'student_program' => ['nullable', 'string', 'max:255', 'exists:courses,course_code'],
            'student_year' => ['nullable', 'string', Rule::in(['1st Year', '2nd Year', '3rd Year', '4th Year'])],
        ];
    }

    public function messages(): array
    {
        return [
            'student_birthdate.before_or_equal' => 'Students must be at least 18 years old.',
        ];
    }
}
