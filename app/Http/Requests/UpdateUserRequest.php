<?php

// app/Http/Requests/UpdateUserRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => ['required', 'string', 'max:255'],
            'role_ids'   => ['nullable', 'array'],
            'role_ids.*' => ['exists:roles,id'],
            'is_admin'   => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'     => 'שם החייל',
            'role_ids' => 'תפקידים',
        ];
    }
}
