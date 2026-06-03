{{-- resources/views/task-templates/index.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'משימות')
@section('heading', 'משימות')
@section('subheading', 'ניהול תבניות המשימות ודרישות התפקידים')

@section('actions')
    <a href="{{ route('task-templates.create') }}" class="btn-primary">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        משימה חדשה
    </a>
@endsection

@section('content')
    @if($templates->isEmpty())
        <div class="card flex flex-col items-center justify-center py-20 text-center">
            <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                <svg class="h-7 w-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-700">אין משימות עדיין</h3>
            <p class="mt-1 mb-5 text-sm text-slate-400">הוסף את המשימה הראשונה כדי להתחיל</p>
            <a href="{{ route('task-templates.create') }}" class="btn-primary btn-sm">הוסף משימה</a>
        </div>
    @else
        <div class="card">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">שם המשימה</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">משך</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">סוג</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">דרישות תפקידים</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">משמרות</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">פעולות</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($templates as $template)
                        <tr class="{{ $template->trashed() ? 'bg-slate-50 opacity-60' : 'hover:bg-slate-50/60' }} transition-colors">
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $template->name }}
                                @if($template->trashed())
                                    <span class="badge badge-red mr-2">הוסר</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                {{ round($template->duration_minutes / 60, 2) }} שעות
                            </td>
                            <td class="px-4 py-4">
                                @if($template->schedule_type === '24_7')
                                    <span class="badge badge-indigo">רציף 24/7</span>
                                @elseif($template->schedule_type === 'daily')
                                    <span class="badge badge-sky">יומי ({{ $template->start_time ? \Carbon\Carbon::parse($template->start_time)->format('H:i') : '' }})</span>
                                @elseif($template->schedule_type === 'specific_days')
                                    <span class="badge badge-violet">ימים נבחרים ({{ $template->start_time ? \Carbon\Carbon::parse($template->start_time)->format('H:i') : '' }})</span>
                                @elseif($template->schedule_type === 'one_off')
                                    <span class="badge badge-slate">חד פעמי ({{ $template->specific_date ? \Carbon\Carbon::parse($template->specific_date)->format('d/m/Y') : '' }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($template->requiredRoles as $role)
                                        <span class="badge badge-emerald">
                                            {{ $role->pivot->required_count }}× {{ $role->name }}
                                        </span>
                                    @empty
                                        <span class="text-slate-400 text-xs">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 text-slate-500">{{ $template->shifts_count }}</td>
                            <td class="px-4 py-4">
                                @unless($template->trashed())
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('task-templates.edit', $template) }}"
                                           class="text-xs font-medium text-indigo-600 hover:text-indigo-800 transition">
                                            עריכה
                                        </a>
                                        <form method="POST" action="{{ route('task-templates.destroy', $template) }}"
                                              onsubmit="return confirm('האם למחוק את המשימה {{ $template->name }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700 transition">
                                                הסר
                                            </button>
                                        </form>
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
