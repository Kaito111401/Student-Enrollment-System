<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Rules\AllowedEmailDomain;
use App\Rules\ValidPersonName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $emailRules = [
            'required',
            'string',
            'lowercase',
            'email:rfc',
            'max:255',
            Rule::unique(User::class)->ignore($this->user()->id),
        ];

        if ($this->input('email') !== $this->user()->email) {
            $emailRules[] = new AllowedEmailDomain;
        }

        return [
            'name' => ['required', 'string', 'max:255', new ValidPersonName],
            'email' => $emailRules,
        ];
    }
}
