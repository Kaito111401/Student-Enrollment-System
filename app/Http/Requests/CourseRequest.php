<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'course_code' => [
                $required,
                'string',
                'max:255',
            ],
            'course_name' => [$required, 'string', 'max:255'],
            'course_description' => [$required, 'string'],
            'units' => [$required, 'integer', 'min:1', 'max:30'],
            'year_level' => [$required, 'string', Rule::in(['1st Year', '2nd Year', '3rd Year', '4th Year'])],
            'school_year' => [
                $required,
                'string',
                'regex:/^(\d{4})-(\d{4})$/',
                'max:9',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! \is_string($value) || ! \preg_match('/^(\d{4})-(\d{4})$/', $value, $years)) {
                        return;
                    }

                    if ((int) $years[2] !== (int) $years[1] + 1) {
                        $fail("The {$attribute} must use consecutive years, such as 2026-2027.");
                    }
                },
            ],
        ];
    }
}
