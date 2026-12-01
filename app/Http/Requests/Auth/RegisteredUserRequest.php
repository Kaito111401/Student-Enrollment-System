<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\AllowedEmailDomain;
use App\Rules\ValidPersonName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class RegisteredUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new ValidPersonName],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email:rfc',
                'max:255',
                'unique:'.User::class,
                new AllowedEmailDomain,
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }
}
