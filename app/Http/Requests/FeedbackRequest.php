<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FeedbackRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $comments = $this->input('comments');

        if (is_string($comments)) {
            $this->merge(['comments' => trim($comments)]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comments' => ['required', 'string', 'max:5000'],
        ];
    }
}
