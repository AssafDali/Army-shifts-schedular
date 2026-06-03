{{-- resources/views/absences/create.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'רישום היעדרות')
@section('heading', 'רישום היעדרות')
@section('subheading', 'חייל שיסומן כנעדר לא יוכל להיות משובץ בזמן ההיעדרות')

@section('actions')
    <a href="{{ route('absences.index') }}" class="btn-secondary">חזרה לרשימה</a>
@endsection

@section('content')
    <div class="mx-auto max-w-xl">
        <div class="card">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-slate-800">פרטי ההיעדרות</h2>
            </div>
            <form method="POST" action="{{ route('absences.store') }}" class="p-6 space-y-5">
                @csrf

                {{-- Soldier select --}}
                <div>
                    <label for="user_id" class="form-label">חייל <span class="text-red-500">*</span></label>
                    <select id="user_id" name="user_id"
                            class="form-input-rtl @error('user_id') border-red-400 ring-2 ring-red-200 @enderror"
                            required>
                        <option value="">בחר חייל...</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Date range --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="start_time" class="form-label">תחילת היעדרות <span class="text-red-500">*</span></label>
                        <input type="datetime-local" id="start_time" name="start_time"
                               value="{{ old('start_time') }}"
                               class="form-input-rtl @error('start_time') border-red-400 @enderror"
                               required>
                        @error('start_time')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="end_time" class="form-label">סיום היעדרות <span class="text-red-500">*</span></label>
                        <input type="datetime-local" id="end_time" name="end_time"
                               value="{{ old('end_time') }}"
                               class="form-input-rtl @error('end_time') border-red-400 @enderror"
                               required>
                        @error('end_time')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Reason --}}
                <div>
                    <label for="reason" class="form-label">סיבה (אופציונלי)</label>
                    <textarea id="reason" name="reason" rows="3"
                              placeholder="לדוגמה: חופשה, אישפוז, טיפול..."
                              class="form-input-rtl @error('reason') border-red-400 @enderror">{{ old('reason') }}</textarea>
                    @error('reason')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Info callout --}}
                <div class="flex items-start gap-3 rounded-lg border border-indigo-100 bg-indigo-50 px-4 py-3">
                    <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-indigo-500" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-xs text-indigo-700">
                        לאחר הרישום, הפעל מחדש את "חולל לוח שיבוצים" בדף הלוז כדי שהמערכת תתחשב בהיעדרות בשיבוצים הבאים.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <a href="{{ route('absences.index') }}" class="btn-secondary">ביטול</a>
                    <button type="submit" class="btn-primary">שמור היעדרות</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Auto-set end_time to start + 24h as a convenience default
    document.getElementById('start_time').addEventListener('change', function () {
        const endField = document.getElementById('end_time');
        if (!endField.value && this.value) {
            const start = new Date(this.value);
            start.setDate(start.getDate() + 1);
            const pad = n => String(n).padStart(2, '0');
            endField.value = start.getFullYear() + '-' +
                             pad(start.getMonth() + 1) + '-' +
                             pad(start.getDate()) + 'T' +
                             pad(start.getHours()) + ':' +
                             pad(start.getMinutes());
        }
    });
</script>
@endpush
