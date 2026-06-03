{{-- resources/views/layouts/sidebar.blade.php --}}
{{-- Master layout for all authenticated pages. --}}
{{-- Uses a fixed RTL right-side sidebar for navigation.  --}}
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'מערכת שיבוצים') | מיליאום</title>
    <meta name="description" content="@yield('description', 'כלי ניהול לוח שיבוצים לכוחות מילואים')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-900 antialiased">

    {{-- ════════════════════════════════════════════════════════════════════ --}}
    {{-- Fixed Right Sidebar (RTL start side)                               --}}
    {{-- ════════════════════════════════════════════════════════════════════ --}}
    <aside class="fixed top-0 right-0 z-50 flex h-full w-64 flex-col border-l border-slate-200 bg-white shadow-[0_0_24px_rgba(0,0,0,0.06)]">

        {{-- Brand --}}
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-lg font-black text-white shadow-sm">מ</div>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold leading-tight text-slate-900">מערכת שיבוצים</p>
                <p class="text-[11px] text-slate-400">כלי ניהול מילואים</p>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto p-3">
            <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-400">תפריט ראשי</p>

            {{-- לוז שבועי --}}
            @php $scheduleActive = request()->routeIs('shifts.*'); @endphp
            <a href="{{ route('shifts.index') }}"
               class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors
                      {{ $scheduleActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="h-5 w-5 flex-shrink-0 {{ $scheduleActive ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>לוז שבועי</span>
                @if($scheduleActive)<span class="mr-auto h-2 w-2 rounded-full bg-indigo-500"></span>@endif
            </a>

            {{-- משימות --}}
            @php $tasksActive = request()->routeIs('task-templates.*'); @endphp
            <a href="{{ route('task-templates.index') }}"
               class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors
                      {{ $tasksActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="h-5 w-5 flex-shrink-0 {{ $tasksActive ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span>משימות</span>
                @if($tasksActive)<span class="mr-auto h-2 w-2 rounded-full bg-indigo-500"></span>@endif
            </a>

            {{-- חיילים --}}
            @php $usersActive = request()->routeIs('users.*'); @endphp
            <a href="{{ route('users.index') }}"
               class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors
                      {{ $usersActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="h-5 w-5 flex-shrink-0 {{ $usersActive ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>חיילים</span>
                @if($usersActive)<span class="mr-auto h-2 w-2 rounded-full bg-indigo-500"></span>@endif
            </a>

            {{-- דוח עומסים --}}
            @php $workloadActive = request()->routeIs('workload.*'); @endphp
            <a href="{{ route('workload.index') }}"
               class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors
                      {{ $workloadActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="h-5 w-5 flex-shrink-0 {{ $workloadActive ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span>דוח עומסים</span>
                @if($workloadActive)<span class="mr-auto h-2 w-2 rounded-full bg-indigo-500"></span>@endif
            </a>

        </nav>

        {{-- User footer --}}
        @auth
        <div class="border-t border-slate-100 p-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                        {{ mb_substr(Auth::user()->name, 0, 1) }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold leading-tight text-slate-800">{{ Auth::user()->name }}</p>
                        <p class="text-[11px] text-slate-400">{{ Auth::user()->is_admin ? 'מנהל' : 'משתמש' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex-shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-500"
                            title="יציאה מהמערכת">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
        @endauth
    </aside>

    {{-- ════════════════════════════════════════════════════════════════════ --}}
    {{-- Main content — offset by sidebar width (mr-64 in RTL = right margin) --}}
    {{-- ════════════════════════════════════════════════════════════════════ --}}
    <div class="mr-64 flex min-h-screen flex-col">

        {{-- Sticky page header --}}
        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white px-8 py-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="mt-0.5 text-sm text-slate-500">@yield('subheading')</p>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    @yield('actions')
                </div>
            </div>
        </header>

        {{-- Page body --}}
        <main class="flex-1 p-8">

            {{-- Flash: success --}}
            @if(session('success'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            @endif

            {{-- Flash: error --}}
            @if(session('error'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-red-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-5a1 1 0 112 0v-2a1 1 0 11-2 0v2zm0-6a1 1 0 112 0 1 1 0 01-2 0z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            @endif

            @yield('content')

        </main>
    </div>

    @stack('scripts')
</body>
</html>
