<?php

// app/Http/Requests/StoreUserRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => ['required', 'string', 'max:255'],
            'role_ids'   => ['required', 'array', 'min:1'],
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
