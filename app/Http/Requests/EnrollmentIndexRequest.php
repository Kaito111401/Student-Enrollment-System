<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(['Pending', 'All'])],
            'enrollment_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
