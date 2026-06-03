{{-- resources/views/absences/index.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'היעדרויות')
@section('heading', 'היעדרויות')
@section('subheading', 'רשימת חיילים שאינם זמינים לשיבוץ')

@section('actions')
    <a href="{{ route('absences.create') }}" class="btn-primary">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        רשום היעדרות
    </a>
@endsection

@section('content')
    <div class="card">
        @if($absences->isEmpty())
            <div class="flex flex-col items-center justify-center py-20 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <svg class="h-7 w-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="font-semibold text-slate-600">כל החיילים זמינים</p>
                <p class="mt-1 text-sm text-slate-400">אין היעדרויות רשומות כרגע</p>
            </div>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">חייל</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">תחילה</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">סיום</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">משך</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">סיבה</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">פעולות</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($absences as $absence)
                        @php
                            $now       = now();
                            $isActive  = $now->between($absence->start_time, $absence->end_time);
                            $isPast    = $now->gt($absence->end_time);
                            $hours     = $absence->start_time->diffInHours($absence->end_time);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors {{ $isActive ? 'bg-amber-50/40' : '' }}">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">
                                        {{ mb_substr($absence->user->name, 0, 1) }}
                                    </div>
                                    <span class="font-semibold text-slate-800">{{ $absence->user->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                {{ $absence->start_time->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                {{ $absence->end_time->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-4 text-slate-500 text-xs">
                                {{ $hours >= 24 ? floor($hours / 24) . ' ימים' : $hours . ' שע׳' }}
                            </td>
                            <td class="px-4 py-4 text-slate-500 text-xs max-w-xs truncate">
                                {{ $absence->reason ?? '—' }}
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    @if($isActive)
                                        <span class="badge badge-amber">פעיל כעת</span>
                                    @elseif($isPast)
                                        <span class="badge badge-slate">הסתיים</span>
                                    @else
                                        <span class="badge badge-indigo">עתידי</span>
                                    @endif
                                    <form method="POST" action="{{ route('absences.destroy', $absence) }}"
                                          onsubmit="return confirm('האם למחוק היעדרות זו?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700 transition">מחק</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $absences->links() }}
            </div>
        @endif
    </div>
@endsection
