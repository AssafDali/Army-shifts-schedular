<?php

// app/Http/Requests/StoreAbsenceRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAbsenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'    => ['required', 'exists:users,id'],
            'start_time' => ['required', 'date'],
            'end_time'   => ['required', 'date', 'after:start_time'],
            'reason'     => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id'    => 'חייל',
            'start_time' => 'תחילת היעדרות',
            'end_time'   => 'סיום היעדרות',
            'reason'     => 'סיבה',
        ];
    }
}
