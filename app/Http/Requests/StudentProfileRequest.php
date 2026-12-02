<?php

namespace App\Http\Requests;

use App\Models\Student;
use App\Rules\AllowedEmailDomain;
use App\Rules\ValidPersonName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $names = [];

        foreach (['student_firstname', 'student_middlename', 'student_lastname', 'student_guardian_name'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $names[$field] = trim($value);
            }
        }

        $this->merge($names);
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    public function rules(): array
    {
        $student = Student::forUser($this->user()->id)->first();
        $latestBirthdate = today()->subYears(18)->toDateString();
        $earliestBirthdate = today()->subYears(100)->toDateString();
        $primaryNationality = $this->input('student_nationality', $student?->student_nationality);
        $countryCodes = array_keys(config('student_profile.countries'));

        return [
            'student_firstname' => ['required', 'string', 'max:16', new ValidPersonName],
            'student_middlename' => ['nullable', 'string', 'max:24', new ValidPersonName],
            'student_lastname' => ['required', 'string', 'max:16', new ValidPersonName],
            'student_email' => [
                'required',
                'email:rfc',
                new AllowedEmailDomain,
                'max:50',
                Rule::unique('students', 'student_email')->ignore($student?->id),
            ],
            'student_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+639(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{9}$/'],
            'student_address' => ['required', 'string', 'max:255'],
            'student_region' => ['required', 'string', 'max:100'],
            'student_province' => ['nullable', 'required_unless:student_region,NCR', 'string', 'max:100'],
            'student_city' => ['required', 'string', 'max:120'],
            'student_barangay' => ['required', 'string', 'max:120'],
            'student_postal_code' => ['required', 'digits:4'],
            'student_gender' => ['required', 'string', Rule::in(['Male', 'Female'])],
            'student_birthdate' => [
                'required',
                'date',
                'before_or_equal:'.$latestBirthdate,
                'after_or_equal:'.$earliestBirthdate,
            ],
            'student_place_of_birth' => ['required', 'string', 'max:255'],
            'student_nationality' => ['required', 'string', Rule::in($countryCodes)],
            'student_second_nationality' => [
                'nullable',
                'string',
                'size:2',
                Rule::in($countryCodes),
                Rule::notIn([$primaryNationality]),
            ],
            'student_religion' => ['nullable', 'string', Rule::in(config('student_profile.religions'))],
            'student_guardian_name' => ['required', 'string', 'max:32', new ValidPersonName],
            'student_guardian_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+639(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{9}$/'],
            'student_guardian_address' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_birthdate.before_or_equal' => 'You must be at least 18 years old.',
            'student_birthdate.after_or_equal' => 'You cannot be more than 100 years old.',
        ];
    }
}
