<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'decline', 'request_changes'])],
            'note' => ['required_if:action,request_changes', 'nullable', 'string', 'min:1', 'max:2000'],
        ];
    }
}
