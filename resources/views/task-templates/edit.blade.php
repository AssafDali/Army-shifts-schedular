{{-- resources/views/task-templates/edit.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'עריכת משימה')
@section('heading', 'עריכת משימה')
@section('subheading', $taskTemplate->name)

@section('actions')
    <a href="{{ route('task-templates.index') }}" class="btn-secondary">חזרה לרשימה</a>
@endsection

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="card">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-slate-800">עריכת פרטי המשימה</h2>
            </div>
            <form id="update-form" method="POST" action="{{ route('task-templates.update', $taskTemplate) }}" class="p-6 space-y-6">
                @csrf @method('PUT')

                {{-- Name --}}
                <div>
                    <label for="name" class="form-label">שם המשימה <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $taskTemplate->name) }}"
                           class="form-input-rtl @error('name') border-red-400 ring-2 ring-red-200 @enderror"
                           required autofocus>
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Duration --}}
                <div>
                    <label for="duration_hours" class="form-label">משך המשמרת (שעות) <span class="text-red-500">*</span></label>
                    <input type="number" id="duration_hours" name="duration_hours"
                           value="{{ old('duration_hours', round($taskTemplate->duration_minutes / 60, 2)) }}"
                           min="0.5" max="168" step="0.5"
                           class="form-input-rtl w-40 @error('duration_hours') border-red-400 ring-2 ring-red-200 @enderror"
                           required>
                    @error('duration_hours')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Schedule Type --}}
                <div>
                    <label for="schedule_type" class="form-label">סוג המשימה <span class="text-red-500">*</span></label>
                    <select name="schedule_type" id="schedule_type" class="form-input-rtl">
                        <option value="24_7" {{ old('schedule_type', $taskTemplate->schedule_type) == '24_7' ? 'selected' : '' }}>רציף 24/7 (ללא הפסקה)</option>
                        <option value="daily" {{ old('schedule_type', $taskTemplate->schedule_type) == 'daily' ? 'selected' : '' }}>יומי (בשעה קבועה)</option>
                        <option value="specific_days" {{ old('schedule_type', $taskTemplate->schedule_type) == 'specific_days' ? 'selected' : '' }}>בימים ספציפיים</option>
                        <option value="one_off" {{ old('schedule_type', $taskTemplate->schedule_type) == 'one_off' ? 'selected' : '' }}>חד פעמי (תאריך ספציפי)</option>
                    </select>
                    @error('schedule_type')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Dynamic Fields Container --}}
                <div id="dynamic-fields" class="p-4 border border-slate-200 rounded-lg bg-slate-50 space-y-4" style="display: none;">
                    {{-- Start Time --}}
                    <div>
                        <label for="start_time" class="form-label">שעת התחלה <span class="text-red-500">*</span></label>
                        <input type="time" name="start_time" id="start_time" value="{{ old('start_time', $taskTemplate->start_time ? \Carbon\Carbon::parse($taskTemplate->start_time)->format('H:i') : '') }}" class="form-input-rtl w-40">
                        @error('start_time')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    {{-- Specific Date --}}
                    <div id="specific_date_container" style="display: none;">
                        <label for="specific_date" class="form-label">תאריך <span class="text-red-500">*</span></label>
                        <input type="date" name="specific_date" id="specific_date" value="{{ old('specific_date', $taskTemplate->specific_date) }}" class="form-input-rtl w-40">
                        @error('specific_date')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    {{-- Days of Week --}}
                    <div id="days_of_week_container" style="display: none;">
                        <label class="form-label">ימים בשבוע <span class="text-red-500">*</span></label>
                        <div class="flex flex-wrap gap-3 mt-2">
                            @php $savedDays = old('days_of_week', is_string($taskTemplate->days_of_week) ? json_decode($taskTemplate->days_of_week, true) : ($taskTemplate->days_of_week ?? [])); @endphp
                            @foreach(['ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת'] as $index => $dayName)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="days_of_week[]" value="{{ $index }}"
                                        {{ is_array($savedDays) && in_array($index, $savedDays) ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    {{ $dayName }}
                                </label>
                            @endforeach
                        </div>
                        @error('days_of_week')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Role Requirements --}}
                <div>
                    <label class="form-label">דרישות תפקידים</label>
                    <p class="mb-3 text-xs text-slate-400">שנה את המספרים לפי הצורך. הכנס 0 להסרת תפקיד.</p>
                    <div class="space-y-2 rounded-lg border border-slate-200 p-4">
                        @foreach($roles as $role)
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-sm font-medium text-slate-700">{{ $role->name }}</span>
                                <div class="flex items-center gap-2">
                                    <input type="number"
                                           name="roles[{{ $role->id }}]"
                                           value="{{ old('roles.' . $role->id, $existingCounts->get($role->id, 0)) }}"
                                           min="0" max="20"
                                           class="w-20 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-center text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition">
                                    <span class="text-xs text-slate-400">כוח אדם</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Submit Buttons --}}
                <div class="flex items-center justify-between border-t border-slate-100 pt-4">
                    <button type="button" onclick="if(confirm('האם למחוק לצמיתות את המשימה {{ $taskTemplate->name }}?')) document.getElementById('delete-form').submit();" class="btn-danger btn-sm">מחק משימה</button>
                    
                    <div class="flex items-center gap-3">
                        <a href="{{ route('task-templates.index') }}" class="btn-secondary">ביטול</a>
                        <button type="submit" form="update-form" class="btn-primary">שמור שינויים</button>
                    </div>
                </div>
            </form>

            {{-- Hidden Delete Form --}}
            <form id="delete-form" method="POST" action="{{ route('task-templates.destroy', $taskTemplate) }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('schedule_type');
        const dynamicFields = document.getElementById('dynamic-fields');
        const dateContainer = document.getElementById('specific_date_container');
        const daysContainer = document.getElementById('days_of_week_container');

        function toggleFields() {
            const val = typeSelect.value;
            dynamicFields.style.display = val === '24_7' ? 'none' : 'block';
            dateContainer.style.display = val === 'one_off' ? 'block' : 'none';
            daysContainer.style.display = val === 'specific_days' ? 'block' : 'none';
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', toggleFields);
            toggleFields();
        }
    });
</script>
@endpush
