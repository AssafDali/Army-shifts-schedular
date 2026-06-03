<?php

// app/Http/Requests/StoreTaskTemplateRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Protected by route middleware('auth')
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:255'],
            'duration_hours'   => ['required', 'numeric', 'min:0.5', 'max:168'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'schedule_type'    => ['required', 'string', 'in:24_7,daily,specific_days,one_off'],
            'start_time'       => ['nullable', 'required_unless:schedule_type,24_7', 'date_format:H:i'],
            'days_of_week'     => ['nullable', 'required_if:schedule_type,specific_days', 'array'],
            'days_of_week.*'   => ['integer', 'min:0', 'max:6'],
            'specific_date'    => ['nullable', 'required_if:schedule_type,one_off', 'date'],
            'roles'            => ['nullable', 'array'],
            'roles.*'          => ['nullable', 'integer', 'min:0', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'             => 'שם המשימה',
            'duration_hours'   => 'משך המשמרת (בשעות)',
            'schedule_type'    => 'סוג המשימה',
            'start_time'       => 'שעת התחלה',
            'days_of_week'     => 'ימים בשבוע',
            'specific_date'    => 'תאריך ספציפי',
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('days_of_week')) {
            $merge['days_of_week'] = array_map('intval', (array) $this->input('days_of_week'));
        }

        if ($this->has('duration_hours') && is_numeric($this->input('duration_hours'))) {
            $merge['duration_minutes'] = (int) round((float) $this->input('duration_hours') * 60);
        }

        $this->merge($merge);
    }
}
