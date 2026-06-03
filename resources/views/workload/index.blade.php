{{-- resources/views/workload/index.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'דוח עומסים')
@section('heading', 'דוח עומסים')
@section('subheading', 'מעקב עומסים וחלוקה הוגנת בין התאריכים ' . $startDate->format('d/m/Y') . ' ל-' . $endDate->format('d/m/Y'))

@section('content')
    {{-- Filter Bar --}}
    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="{{ route('workload.index') }}" method="GET" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div>
                <label for="start_date" class="mb-1 block text-sm font-medium text-slate-700">מתאריך</label>
                <input type="date" name="start_date" id="start_date" 
                       value="{{ $startDate->format('Y-m-d') }}"
                       class="block w-full rounded-md border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            </div>
            
            <div>
                <label for="end_date" class="mb-1 block text-sm font-medium text-slate-700">עד תאריך</label>
                <input type="date" name="end_date" id="end_date" 
                       value="{{ $endDate->format('Y-m-d') }}"
                       class="block w-full rounded-md border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            </div>
            
            <button type="submit" class="rounded-md bg-indigo-600 px-6 py-2 text-sm font-bold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                חשב עומסים לתקופה
            </button>
            
            <a href="{{ route('workload.index', [
                'start_date' => now()->startOfWeek(\Carbon\Carbon::SUNDAY)->format('Y-m-d'),
                'end_date' => now()->endOfWeek(\Carbon\Carbon::SATURDAY)->format('Y-m-d')
            ]) }}" 
               class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                עומס לשבוע הנוכחי
            </a>
        </form>
    </div>
    {{-- Top KPI Cards --}}
    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        {{-- Fairness Score --}}
        <div class="card flex flex-col items-center justify-center p-6">
            <h3 class="mb-2 text-sm font-semibold text-slate-500">ציון הוגנות פלוגתי</h3>
            @php
                $fairnessColor = $fairnessScore > 85 ? 'text-emerald-500' : 'text-amber-500';
            @endphp
            <div class="text-4xl font-black {{ $fairnessColor }}">
                {{ round($fairnessScore) }}%
            </div>
            <p class="mt-2 text-xs text-slate-400">מבוסס על סטיית תקן שעות עבודה</p>
        </div>

        {{-- Role Averages --}}
        <div class="card p-6">
            <h3 class="mb-4 text-sm font-semibold text-slate-500">ממוצע שעות לפי תפקיד</h3>
            <ul class="space-y-2 text-sm">
                @foreach($roleAverages as $role => $avg)
                    <li class="flex items-center justify-between">
                        <span class="font-medium text-slate-700">{{ $role }}</span>
                        <span class="text-slate-500">{{ $avg }} שעות</span>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Cohort Averages --}}
        <div class="card p-6">
            <h3 class="mb-4 text-sm font-semibold text-slate-500">ממוצע שעות עבודה לפי סבב יציאות</h3>
            <ul class="space-y-2 text-sm">
                @foreach($cohortAverages as $cohort => $avg)
                    <li class="flex items-center justify-between">
                        <span class="font-medium text-slate-700">{{ $cohort }}</span>
                        <span class="text-slate-500">{{ $avg }} שעות</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
        {{-- Main Heatmap Table --}}
        <div class="card lg:col-span-3 overflow-hidden">
            <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
                <h3 class="text-sm font-semibold text-slate-800">עומס אישי</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">שם החייל</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">מס׳ משמרות</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">סה״כ שעות</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">שעות לילה</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">שעות מנוחה</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">ציון עייפות</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stats as $stat)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-sky-100 text-sm font-bold text-sky-700">
                                            {{ mb_substr($stat['name'], 0, 1) }}
                                        </div>
                                        <div>
                                            <p class="font-semibold text-slate-800">{{ $stat['name'] }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $stat['cohort'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $stat['total_shifts'] }}</td>
                                <td class="px-4 py-4">
                                    @php
                                        $h = $stat['total_hours'];
                                        $bg = 'bg-green-50 text-green-700';
                                        if ($h >= 25) $bg = 'bg-red-50 text-red-700';
                                        elseif ($h >= 13) $bg = 'bg-yellow-50 text-yellow-700';
                                    @endphp
                                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-bold {{ $bg }}">
                                        {{ round($h, 1) }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-slate-600 font-medium">{{ round($stat['total_night_hours'], 1) }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ round($stat['rest_hours'], 1) }}</td>
                                <td class="px-4 py-4">
                                    @php
                                        $score = $stat['fatigue_score'];
                                        $colorClass = 'bg-emerald-100 text-emerald-700'; // Normal
                                        if ($score > 80) $colorClass = 'bg-red-100 text-red-700'; // High fatigue
                                        elseif ($score > 50) $colorClass = 'bg-amber-100 text-amber-700'; // Medium fatigue
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $colorClass }}">
                                        {{ round($score, 1) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Sidebar: Freshest Soldiers --}}
        <div class="card self-start p-6">
            <div class="mb-4 flex items-center gap-2">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800">5 הרעננים ביותר בבסיס כרגע</h3>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach($freshestUsers as $user)
                    <li class="py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-700">{{ $user['name'] }}</p>
                            <p class="text-[10px] text-slate-400">משמרות: {{ $user['total_shifts'] }} | שעות: {{ round($user['total_hours'], 1) }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-600">
                            פנוי
                        </span>
                    </li>
                @endforeach
                @if($freshestUsers->isEmpty())
                    <li class="py-3 text-xs text-slate-500 text-center">אין חיילים פנויים בבסיס</li>
                @endif
            </ul>
        </div>
    </div>
@endsection
