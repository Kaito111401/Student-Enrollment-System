<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\AllowedEmailDomain;
use App\Rules\ValidPersonName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    private const NAME_FIELDS = [
        'student_firstname',
        'student_middlename',
        'student_lastname',
        'student_guardian_name',
    ];

    private const TEXT_FIELDS = [
        'student_email',
        'student_phone',
        'student_address',
        'student_region',
        'student_province',
        'student_city',
        'student_barangay',
        'student_postal_code',
        'student_gender',
        'student_place_of_birth',
        'student_nationality',
        'student_second_nationality',
        'student_religion',
        'student_guardian_phone',
        'student_guardian_address',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitized = [];

        foreach (self::NAME_FIELDS as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $sanitized[$field] = trim($value);
            }
        }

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
        $earliestBirthdate = today()->subYears(100)->toDateString();
        $user = $this->route('user');
        $student = $user instanceof User ? $user->student : null;
        $studentId = $student?->id;
        $primaryNationality = $this->input('student_nationality', $student?->student_nationality);
        $countryCodes = array_keys(config('student_profile.countries'));

        return [
            'student_firstname' => [$required, 'string', 'max:16', new ValidPersonName],
            'student_middlename' => ['nullable', 'string', 'max:24', new ValidPersonName],
            'student_lastname' => [$required, 'string', 'max:16', new ValidPersonName],
            'student_email' => [
                $required,
                'email:rfc',
                new AllowedEmailDomain,
                'max:50',
                Rule::unique('students', 'student_email')->ignore($studentId),
            ],
            'student_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+639(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{9}$/'],
            'student_address' => [$required, 'string', 'max:255'],
            'student_region' => [$required, 'string', 'max:100'],
            'student_province' => [
                'nullable',
                Rule::requiredIf(fn () => ($required === 'required' || $this->exists('student_region'))
                    && $this->input('student_region') !== 'NCR'),
                'string',
                'max:100',
            ],
            'student_city' => [$required, 'string', 'max:120'],
            'student_barangay' => [$required, 'string', 'max:120'],
            'student_postal_code' => [$required, 'digits:4'],
            'student_gender' => [$required, 'string', Rule::in(['Male', 'Female'])],
            'student_birthdate' => [
                $required,
                'date',
                'before_or_equal:'.$latestBirthdate,
                'after_or_equal:'.$earliestBirthdate,
            ],
            'student_place_of_birth' => [$required, 'string', 'max:255'],
            'student_nationality' => [$required, 'string', Rule::in($countryCodes)],
            'student_second_nationality' => [
                'nullable',
                'string',
                'size:2',
                Rule::in($countryCodes),
                Rule::notIn([$primaryNationality]),
            ],
            'student_religion' => ['nullable', 'string', Rule::in(config('student_profile.religions'))],
            'student_guardian_name' => [$required, 'string', 'max:32', new ValidPersonName],
            'student_guardian_phone' => ['nullable', 'string', 'max:13', 'regex:/^\+639(?![0-9]*([0-9])(?:[0-9]*\1){5})[0-9]{9}$/'],
            'student_guardian_address' => [$required, 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_birthdate.before_or_equal' => 'Students must be at least 18 years old.',
            'student_birthdate.after_or_equal' => 'Students cannot be more than 100 years old.',
        ];
    }
}
