{{-- resources/views/shifts/index.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'לוז שבועי')
@section('heading', 'לוז שיבוצים שבועי')
@section('subheading')
    <div class="flex items-center gap-3">
        <a href="{{ route('shifts.index', ['start_date' => $prevWeekStart->toDateString()]) }}"
           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-colors"
           title="שבוע קודם">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
        <span class="text-sm font-medium text-slate-600">
            שבוע: {{ $weekStart->locale('he')->translatedFormat('d/m/Y') }} — {{ $weekStart->copy()->addDays(6)->locale('he')->translatedFormat('d/m/Y') }}
        </span>
        <a href="{{ route('shifts.index', ['start_date' => $nextWeekStart->toDateString()]) }}"
           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-colors"
           title="שבוע הבא">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        @unless($isCurrentWeek)
            <a href="{{ route('shifts.index') }}"
               class="mr-2 inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors">
                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0h4"/>
                </svg>
                השבוע
            </a>
        @endunless
    </div>
@endsection

@section('actions')
    {{-- Generate Schedule --}}
    <form id="gen-form" action="{{ route('shifts.generate') }}" method="POST" class="flex items-center gap-2">
        @csrf
        <input type="hidden" name="start_date" value="{{ $weekStart->toDateString() }}">
        <select name="regenerate_from" id="regenerate-from"
                class="rounded-lg border-slate-300 bg-white text-sm text-slate-700 py-2 pl-8 pr-3
                       focus:border-indigo-500 focus:ring-indigo-500 cursor-pointer">
            <option value="all">כל השבוע</option>
            <option value="1">מיום שני</option>
            <option value="2">מיום שלישי</option>
            <option value="3">מיום רביעי</option>
            <option value="4">מיום חמישי</option>
            <option value="5">מיום שישי</option>
            <option value="6">מיום שבת</option>
        </select>
        <button id="gen-btn" type="submit" class="btn-primary"
                onclick="this.disabled=true; this.innerHTML='<svg class=\'h-4 w-4 animate-spin\' fill=\'none\' viewBox=\'0 0 24 24\'><circle class=\'opacity-25\' cx=\'12\' cy=\'12\' r=\'10\' stroke=\'currentColor\' stroke-width=\'4\'></circle><path class=\'opacity-75\' fill=\'currentColor\' d=\'M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z\'></path></svg> מחולל...'; this.form.submit();">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            חולל לוח שיבוצים
        </button>
    </form>

    {{-- WhatsApp Export --}}
    <button id="export-btn" onclick="exportSchedule()" class="btn-secondary">
        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
        </svg>
        ייצוא לוואטסאפ
    </button>
@endsection

@section('content')

    {{-- ── Stats Strip ─────────────────────────────────────────────────────── --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="card px-5 py-4">
            <p class="text-2xl font-black text-slate-800">{{ $stats['total_shifts'] }}</p>
            <p class="mt-0.5 text-xs font-medium text-slate-400">סה"כ משמרות</p>
        </div>
        <div class="card px-5 py-4">
            <p class="text-2xl font-black text-slate-800">{{ $stats['required_slots'] }}</p>
            <p class="mt-0.5 text-xs font-medium text-slate-400">תקנים נדרשים</p>
        </div>
        <div class="card px-5 py-4">
            <p class="text-2xl font-black text-emerald-600">{{ $stats['filled_slots'] }}</p>
            <p class="mt-0.5 text-xs font-medium text-slate-400">תקנים שאוישו</p>
        </div>
        <div class="card px-5 py-4">
            <p class="text-2xl font-black {{ $stats['missing_slots'] > 0 ? 'text-red-500' : 'text-slate-800' }}">
                {{ $stats['missing_slots'] }}
            </p>
            <p class="mt-0.5 text-xs font-medium text-slate-400">חורים</p>
        </div>
    </div>

    {{-- ── Unified Master Table — captured by html2canvas ──────────────────── --}}
    <div id="capture-zone">
        @php
            $hebrewDays = ['ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת'];
        @endphp

        @if($taskNames->isNotEmpty())
        <div class="card">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50">
                            <th class="sticky right-0 z-10 border-b border-l border-slate-200 bg-slate-100 px-4 py-3 text-right text-xs font-semibold text-slate-500 w-24">
                                משימה
                            </th>
                            @foreach($days as $day)
                                @php
                                    $isToday   = $day->isToday();
                                    $isWeekend = $day->dayOfWeek === 5 || $day->dayOfWeek === 6;
                                @endphp
                                <th class="border-b border-slate-200 px-3 py-3 text-center min-w-[160px]
                                    {{ $isToday ? 'bg-indigo-50' : ($isWeekend ? 'bg-amber-50/40' : 'bg-slate-50') }}">
                                    <span class="block text-sm font-bold {{ $isToday ? 'text-indigo-700' : 'text-slate-700' }}">
                                        {{ $hebrewDays[$day->dayOfWeek] }}
                                    </span>
                                    <span class="block text-[11px] font-normal {{ $isToday ? 'text-indigo-400' : 'text-slate-400' }}">
                                        {{ $day->format('d/m') }}
                                        @if($isToday)
                                            · היום
                                        @endif
                                    </span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $bgColors = ['bg-blue-50', 'bg-emerald-50', 'bg-amber-50', 'bg-purple-50', 'bg-rose-50', 'bg-cyan-50', 'bg-indigo-50'];
                        @endphp
                        @foreach($taskNames as $index => $taskName)
                            <tr class="border-b border-slate-100 last:border-0">
                                {{-- Task label — sticky on horizontal scroll --}}
                                @php
                                    $taskBg = $bgColors[$index % count($bgColors)];
                                @endphp
                                <td class="sticky right-0 z-10 border-l border-slate-200 {{ $taskBg }} px-4 py-3 text-right align-top">
                                    <span class="text-xs font-bold text-slate-800 tracking-tight">{{ $taskName }}</span>
                                </td>

                                @foreach($days as $day)
                                    @php
                                        $taskShifts = $grid->get($taskName, collect());
                                        $cellShifts = $taskShifts->get($day->toDateString(), collect());
                                        $isToday    = $day->isToday();
                                        $isWeekend  = $day->dayOfWeek === 5 || $day->dayOfWeek === 6;
                                    @endphp

                                    <td class="border-r border-slate-100 px-2 py-2 align-top min-w-[160px]
                                        {{ $isToday ? 'bg-indigo-50/30' : ($isWeekend ? 'bg-amber-50/20' : '') }}">

                                        @if($cellShifts->isNotEmpty())
                                            <div class="space-y-2">
                                                @foreach($cellShifts as $shift)
                                                    @php
                                                        $hasWarning = $shift->assignments->where('has_warning', true)->isNotEmpty();
                                                        $isUnfilled = $shift->assignments->isEmpty();
                                                        $startTime  = $shift->start_time->format('H:i');
                                                        $endTime    = $shift->end_time->format('H:i');
                                                    @endphp

                                                    {{-- Mini-card per shift in this cell --}}
                                                    <div class="rounded-lg border p-2 transition-shadow hover:shadow-sm
                                                        {{ $hasWarning
                                                            ? 'border-amber-300 bg-amber-50'
                                                            : ($isUnfilled
                                                                ? 'border-red-200 bg-red-50'
                                                                : 'border-slate-200 bg-white') }}">

                                                        {{-- Shift header --}}
                                                        <div class="flex items-center justify-between mb-1">
                                                            <span class="text-[10px] font-black uppercase tracking-wide text-slate-500">
                                                                {{ $startTime }}–{{ $endTime }}
                                                            </span>
                                                            <button type="button" class="transition-colors focus:outline-none"
                                                                    data-shift-id="{{ $shift->id }}"
                                                                    data-shift-start="{{ $shift->start_time->toIso8601String() }}"
                                                                    data-shift-end="{{ $shift->end_time->toIso8601String() }}"
                                                                    data-task-name="{{ $shift->taskTemplate?->name ?? 'משימה' }}"
                                                                    data-roles="{{ $shift->taskTemplate?->requiredRoles->toJson() }}"
                                                                    data-assignments="{{ $shift->assignments->toJson() }}"
                                                                    onclick="openShiftModal(this)">
                                                                <svg class="w-4 h-4 text-slate-500 hover:text-slate-800 cursor-pointer block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                                </svg>
                                                            </button>
                                                        </div>

                                                        {{-- Assignments --}}
                                                        @if($shift->assignments->isNotEmpty())
                                                            @foreach($shift->assignments as $assignment)
                                                                <div class="flex items-center gap-1 mb-0.5 last:mb-0">
                                                                    <span class="inline-block h-1.5 w-1.5 rounded-full flex-shrink-0
                                                                        {{ $assignment->is_locked ? 'bg-purple-500' : ($assignment->has_warning ? 'bg-amber-400' : 'bg-emerald-400') }}"></span>
                                                                    <span class="text-[11px] font-semibold text-slate-800 leading-tight">
                                                                        {{ $assignment->user?->name ?? 'חייל שהוסר' }}
                                                                        @if($assignment->user?->primary_role_name)
                                                                            <span class="text-[9px] text-slate-400">({{ $assignment->user->primary_role_name }})</span>
                                                                        @endif
                                                                    </span>
                                                                    <span class="text-[9px] text-slate-400 mr-auto">
                                                                        {{ $assignment->role->name }}
                                                                    </span>
                                                                </div>
                                                            @endforeach

                                                            @if($hasWarning)
                                                                <div class="mt-1 flex items-center gap-1 rounded bg-amber-100 px-1.5 py-0.5">
                                                                    <span class="text-[10px] font-semibold text-amber-700">⚠ 4 שע׳ מנוחה</span>
                                                                </div>
                                                            @endif
                                                        @else
                                                            <span class="text-[10px] font-medium text-red-400">⛔ לא אוייש</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-slate-200 text-sm select-none">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
            {{-- Empty state --}}
            <div class="card flex flex-col items-center justify-center py-20 text-center">
                <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100">
                    <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-700">אין שיבוצים לשבוע זה</h3>
                <p class="mt-1 mb-6 text-sm text-slate-400">לחץ על "חולל לוח שיבוצים" להפעלת המנוע האוטומטי</p>
                <form action="{{ route('shifts.generate') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-primary">חולל לוח שיבוצים</button>
                </form>
            </div>
        @endif
    </div>{{-- #capture-zone --}}

    {{-- Legend --}}
    @if($taskNames->isNotEmpty())
    <div class="mt-6 flex flex-wrap items-center gap-5 text-xs text-slate-500">
        <span class="font-semibold text-slate-400">מקרא:</span>
        <div class="flex items-center gap-1.5">
            <div class="h-3 w-3 rounded-sm border border-amber-300 bg-amber-50"></div>
            <span>מנוחה מינימלית (4 שעות)</span>
        </div>
        <div class="flex items-center gap-1.5">
            <div class="h-3 w-3 rounded-sm border border-red-200 bg-red-50"></div>
            <span>לא אוייש</span>
        </div>
        <div class="flex items-center gap-1.5">
            <div class="h-3 w-3 rounded-sm border border-indigo-200 bg-indigo-50"></div>
            <span>היום</span>
        </div>
        <div class="flex items-center gap-1.5">
            <div class="h-3 w-3 rounded-sm border border-amber-200 bg-amber-50/40"></div>
            <span>סוף שבוע</span>
        </div>
        <div class="flex items-center gap-1.5">
            <div class="h-1.5 w-1.5 rounded-full bg-purple-500"></div>
            <span>שיבוץ נעול</span>
        </div>
    </div>
    @endif

    {{-- Smart Shift Editor Modal --}}
    <div id="edit-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 hidden opacity-0 transition-opacity duration-200">
        <div class="card w-full max-w-md p-6 transform scale-95 transition-transform duration-200 max-h-[90vh] flex flex-col" id="edit-modal-content">
            <div class="mb-4 flex items-center justify-between flex-shrink-0">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">עריכת משמרת (חכמה)</h3>
                    <p id="modal-shift-details" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <div class="overflow-y-auto flex-grow -mx-6 px-6 pb-2">
                <form id="edit-form" method="POST" action="">
                    @csrf
                    <div id="modal-slots-container" class="space-y-4">
                        {{-- Slots injected here by JS --}}
                    </div>
                </form>
            </div>

            <div class="mt-6 flex justify-end gap-3 flex-shrink-0 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeEditModal()" class="btn-secondary">ביטול</button>
                <button type="button" onclick="document.getElementById('edit-form').submit()" class="btn-primary">שמור ועדכן</button>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
{{-- html2canvas from CDN --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script>
/**
 * Capture the #capture-zone as a high-resolution PNG and download it.
 */
function exportSchedule() {
    const zone    = document.getElementById('capture-zone');
    const btn     = document.getElementById('export-btn');
    const origTxt = btn.innerHTML;

    btn.disabled  = true;
    btn.innerHTML = '<svg class="h-4 w-4 animate-spin text-emerald-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> מייצר...';

    window.scrollTo({ top: 0, behavior: 'instant' });

    html2canvas(zone, {
        scale:                  2,
        useCORS:                true,
        allowTaint:             true,
        foreignObjectRendering: false,
        backgroundColor:        '#f8fafc',
        imageTimeout:           0,
        logging:                false,
        removeContainer:        true,
    }).then(function(canvas) {
        const weekLabel = '{{ $weekStart->format("d-m-Y") }}';
        const link      = document.createElement('a');
        link.download   = 'לוח-שיבוצים-' + weekLabel + '.png';
        link.href       = canvas.toDataURL('image/png', 1.0);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }).catch(function(err) {
        console.error('[html2canvas] Export failed:', err);
        alert('שגיאה בייצוא: ' + err.message);
    }).finally(function() {
        btn.disabled  = false;
        btn.innerHTML = origTxt;
    });
}

const usersByRole = @json($usersByRole);
const allUsers = @json($allUsers);

function openShiftModal(btn) {
    const shiftId = btn.getAttribute('data-shift-id');
    const startIso = btn.getAttribute('data-shift-start');
    const endIso = btn.getAttribute('data-shift-end');
    const taskName = btn.getAttribute('data-task-name');
    const roles = JSON.parse(btn.getAttribute('data-roles'));
    const assignments = JSON.parse(btn.getAttribute('data-assignments'));

    const shiftStart = new Date(startIso);
    const shiftEnd = new Date(endIso);

    const modal = document.getElementById('edit-modal');
    const content = document.getElementById('edit-modal-content');
    const form = document.getElementById('edit-form');
    const container = document.getElementById('modal-slots-container');
    const details = document.getElementById('modal-shift-details');

    form.action = '/shifts/' + shiftId + '/assignments';
    
    const timeStr = shiftStart.toLocaleTimeString('he-IL', {hour: '2-digit', minute:'2-digit'}) + ' – ' + 
                    shiftEnd.toLocaleTimeString('he-IL', {hour: '2-digit', minute:'2-digit'});
    details.innerText = taskName + ' | ' + timeStr;

    container.innerHTML = ''; // Clear old slots

    let slotIndex = 0;

    roles.forEach(role => {
        const requiredCount = parseInt(role.pivot.required_count);
        // Find existing assignments for this role
        const roleAssignments = assignments.filter(a => a.role_id === role.id);
        
        // Users eligible for this role
        let eligibleUsers = [];
        if (role.name === 'לוחם') {
            eligibleUsers = allUsers;
        } else {
            eligibleUsers = usersByRole[role.id] || [];
        }

        for (let i = 0; i < requiredCount; i++) {
            const assignment = roleAssignments[i] || null;
            const assignmentId = assignment ? assignment.id : '';
            const currentUserId = assignment ? assignment.user_id : '';

            // Build options
            let optionsHtml = '<option value="">-- ללא שיבוץ --</option>';
            eligibleUsers.forEach(user => {
                // Check absences
                let isAbsent = false;
                if (user.absences && user.absences.length > 0) {
                    isAbsent = user.absences.some(abs => {
                        const absStart = new Date(abs.start_time);
                        const absEnd = new Date(abs.end_time);
                        return absStart < shiftEnd && absEnd > shiftStart;
                    });
                }
                
                // If they are absent, we shouldn't show them, UNLESS they are already assigned to this exact slot
                if (!isAbsent || user.id == currentUserId) {
                    const selected = (user.id == currentUserId) ? 'selected' : '';
                    const absentWarning = isAbsent ? ' (מוזן היעדרות!)' : '';
                    optionsHtml += `<option value="${user.id}" ${selected}>${user.name}${absentWarning}</option>`;
                }
            });

            const html = `
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                        <label class="text-sm font-bold text-slate-700">${role.name}</label>
                        <span class="text-[10px] text-slate-400">תקן ${i + 1} מתוך ${requiredCount}</span>
                    </div>
                    <input type="hidden" name="assignments[${slotIndex}][id]" value="${assignmentId}">
                    <input type="hidden" name="assignments[${slotIndex}][role_id]" value="${role.id}">
                    <select name="assignments[${slotIndex}][user_id]" class="w-full rounded-md border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        ${optionsHtml}
                    </select>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
            slotIndex++;
        }
    });

    modal.classList.remove('hidden');
    void modal.offsetWidth;
    modal.classList.remove('opacity-0');
    content.classList.remove('scale-95');
}

function closeEditModal() {
    const modal = document.getElementById('edit-modal');
    const content = document.getElementById('edit-modal-content');

    modal.classList.add('opacity-0');
    content.classList.add('scale-95');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}
</script>
@endpush
