{{-- resources/views/users/index.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'חיילים')
@section('heading', 'חיילים')
@section('subheading', 'ניהול הרשימה האישית ותפקידים')

@section('actions')
    <a href="{{ route('users.create') }}" class="btn-primary">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        הוסף חייל
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <p class="text-sm text-slate-500">
                {{ $users->whereNull('deleted_at')->count() }} פעילים ·
                {{ $users->whereNotNull('deleted_at')->count() }} בארכיון
            </p>
            <input type="text" id="searchInput" placeholder="חפש חייל..." class="form-input-rtl text-sm py-1.5 w-64">
        </div>

        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">שם</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">דוא"ל</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">תפקידים</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">שיבוצים</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">יציאות הביתה</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">פעולות</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $user)
                    <tr class="{{ $user->trashed() ? 'bg-slate-50/70 opacity-60' : 'hover:bg-slate-50/60' }} transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                                    {{ mb_substr($user->name, 0, 1) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-800 leading-tight">{{ $user->name }}</p>
                                    @if($user->is_admin)
                                        <p class="text-[11px] text-indigo-500">מנהל</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-slate-500 text-xs">{{ $user->email }}</td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap gap-1">
                                @forelse($user->roles as $role)
                                    <span class="badge badge-indigo">{{ $role->name }}</span>
                                @empty
                                    <span class="text-slate-300 text-xs">—</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-4 text-slate-500">{{ $user->assignments_count }}</td>
                        <td class="px-4 py-4">
                            @if($user->absences->isNotEmpty())
                                <div class="flex flex-col gap-1.5">
                                    @foreach($user->absences as $absence)
                                        <div class="flex items-center gap-2 rounded bg-amber-50 px-2 py-1 text-[11px] border border-amber-200">
                                            <span class="text-amber-800 font-medium">
                                                {{ $absence->start_time->format('d/m H:i') }} עד {{ $absence->end_time->format('d/m H:i') }}
                                            </span>
                                            <form method="POST" action="{{ route('absences.destroy', $absence) }}" class="mr-auto" onsubmit="return confirm('האם למחוק היעדרות זו?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-500 hover:text-red-700 font-bold" title="מחק">×</button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($user->trashed())
                                <span class="badge badge-red">בארכיון</span>
                            @else
                                <span class="text-slate-300 text-xs">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            @unless($user->trashed())
                                <div class="flex items-center gap-3">
                                    <button type="button" onclick="openAbsenceModal({{ $user->id }}, '{{ addslashes($user->name) }}')"
                                            class="text-xs font-medium text-emerald-600 hover:text-emerald-800 transition">
                                        הזן יציאה הביתה
                                    </button>
                                    <a href="{{ route('users.edit', $user) }}"
                                       class="text-xs font-medium text-indigo-600 hover:text-indigo-800 transition">עריכה</a>
                                    <form method="POST" action="{{ route('users.destroy', $user) }}"
                                          onsubmit="return confirm('האם להסיר את {{ $user->name }}? הנתונים ההיסטוריים יישמרו.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700 transition">הסר</button>
                                    </form>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-16 text-center text-slate-400">
                            אין חיילים. <a href="{{ route('users.create') }}" class="text-indigo-600 underline">הוסף חייל</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal for adding absence --}}
    <div id="absenceModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 backdrop-blur-sm" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-xl bg-white text-right shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <form id="absenceForm" method="POST" action="{{ route('absences.store') }}" class="flex flex-col">
                    @csrf
                    <input type="hidden" name="user_id" id="modal_user_id" value="">
                    
                    <div class="bg-white px-6 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mt-3 w-full text-right sm:mt-0">
                                <h3 class="text-lg font-semibold leading-6 text-slate-900" id="modal-title">הזן יציאה הביתה</h3>
                                <p class="mt-1 text-sm text-slate-500" id="modal_user_name_display"></p>
                                
                                <div class="mt-6 grid grid-cols-2 gap-4">
                                    <div>
                                        <label for="start_time" class="form-label">יציאה <span class="text-red-500">*</span></label>
                                        <input type="datetime-local" id="start_time" name="start_time" class="form-input-rtl w-full" required>
                                    </div>
                                    <div>
                                        <label for="end_time" class="form-label">חזרה <span class="text-red-500">*</span></label>
                                        <input type="datetime-local" id="end_time" name="end_time" class="form-input-rtl w-full" required>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <label for="reason" class="form-label">סיבה (אופציונלי)</label>
                                    <input type="text" id="reason" name="reason" placeholder="לדוגמה: חופשת סוף שבוע" class="form-input-rtl w-full">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 gap-3">
                        <button type="submit" class="btn-primary w-full sm:w-auto">שמור יציאה</button>
                        <button type="button" onclick="closeAbsenceModal()" class="btn-secondary mt-3 w-full sm:mt-0 sm:w-auto">ביטול</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openAbsenceModal(userId, userName) {
        document.getElementById('modal_user_id').value = userId;
        document.getElementById('modal_user_name_display').innerText = 'עבור: ' + userName;
        
        // Default to today at 12:00 for start, and tomorrow at 12:00 for end
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const startStr = now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate()) + 'T12:00';
        
        const tomorrow = new Date(now);
        tomorrow.setDate(tomorrow.getDate() + 1);
        const endStr = tomorrow.getFullYear() + '-' + pad(tomorrow.getMonth()+1) + '-' + pad(tomorrow.getDate()) + 'T12:00';
        
        document.getElementById('start_time').value = startStr;
        document.getElementById('end_time').value = endStr;
        document.getElementById('reason').value = '';
        
        document.getElementById('absenceModal').classList.remove('hidden');
    }

    function closeAbsenceModal() {
        document.getElementById('absenceModal').classList.add('hidden');
    }

    document.getElementById('start_time').addEventListener('change', function () {
        const endField = document.getElementById('end_time');
        if (this.value) {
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

    document.getElementById('searchInput')?.addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(row => {
            // Only filter rows that actually contain a name (ignore empty state rows)
            const nameEl = row.querySelector('td:first-child p.font-semibold');
            if (nameEl) {
                const name = nameEl.textContent.toLowerCase();
                row.style.display = name.includes(term) ? '' : 'none';
            }
        });
    });
</script>
@endpush
