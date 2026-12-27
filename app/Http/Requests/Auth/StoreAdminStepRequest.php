<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminStepRequest extends FormRequest
{
    /**
     * The first account sets the school up, so it must be able to. The
     * school is new, so its email cannot clash with anyone in it.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in([UserRole::Principal->value, UserRole::Admin->value])],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'authorisation' => ['accepted'],
        ];
    }
}
