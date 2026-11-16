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
                Rule::unique('courses', 'course_code')->ignore($this->route('course')),
            ],
            'course_name' => [$required, 'string', 'max:255'],
            'course_description' => [$required, 'string'],
            'units' => [$required, 'integer', 'min:1', 'max:99'],
        ];
    }
}
