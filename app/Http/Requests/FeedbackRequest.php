<?php

namespace App\Http\Requests;

use App\Rules\AllowedEmailDomain;
use Illuminate\Foundation\Http\FormRequest;

class FeedbackRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $fields = [];

        foreach (['full_name', 'email', 'comments'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $fields[$field] = trim($value);
            }
        }

        $this->merge($fields);
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', new AllowedEmailDomain, 'max:255'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comments' => ['required', 'string', 'max:5000'],
        ];
    }
}
