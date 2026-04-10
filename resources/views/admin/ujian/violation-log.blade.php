<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Violation Log | ONMAI Admin</title>

    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,700" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Roboto+Slab:400,300,700" rel="stylesheet">
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-body text-gray-800 flex h-screen overflow-hidden relative">

    {{-- SIDEBAR OVERLAY --}}
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-20 hidden transition-opacity opacity-0 lg:hidden"></div>

    {{-- SIDEBAR --}}
    <aside id="sidebar" class="w-64 bg-darker text-white fixed inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0 flex flex-col shadow-2xl z-30 transition-transform duration-300 ease-in-out">
        <div class="h-20 flex items-center justify-center border-b border-gray-800 shrink-0">
            <a href="#" class="flex items-center gap-2 text-xl font-bold font-heading text-brand tracking-widest">
                <i class="fas fa-crown"></i> ADMIN
            </a>
        </div>
        <nav class="flex-1 overflow-y-auto py-4">
            <ul class="space-y-1">
                <li><a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-6 py-3 text-gray-400 hover:bg-gray-800 hover:text-brand transition"><i class="fas fa-tachometer-alt w-5 text-center"></i> Dashboard</a></li>
                <li><a href="{{ route('guru.index') }}" class="flex items-center gap-3 px-6 py-3 text-gray-400 hover:bg-gray-800 hover:text-brand transition"><i class="fas fa-user-tie w-5 text-center"></i> Data Guru</a></li>
                <li><a href="{{ route('siswa.index') }}" class="flex items-center gap-3 px-6 py-3 text-gray-400 hover:bg-gray-800 hover:text-brand transition"><i class="fas fa-user-graduate w-5 text-center"></i> Data Siswa</a></li>
                <li><a href="{{ route('admin.ujian.index') }}" class="flex items-center gap-3 px-6 py-3 bg-gray-800 border-r-4 border-brand text-white transition"><i class="fas fa-file-alt w-5 text-center"></i> Bank Soal</a></li>
            </ul>
        </nav>
        <div class="p-4 border-t border-gray-800 shrink-0">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-red-600/20 text-red-500 hover:bg-red-600 hover:text-white rounded-lg transition duration-300 font-bold text-sm">
                    <i class="fas fa-sign-out-alt"></i> LOGOUT
                </button>
            </form>
        </div>
    </aside>

    {{-- MAIN --}}
    <div class="flex-1 flex flex-col h-screen overflow-hidden w-full">
        <header class="h-20 bg-white shadow-sm flex items-center justify-between px-4 md:px-8 border-b-4 border-brand z-10 shrink-0">
            <button id="sidebar-toggle" class="md:hidden text-gray-600 text-2xl focus:outline-none hover:text-brand transition">
                <i class="fas fa-bars"></i>
            </button>
            <h2 class="text-xl font-bold font-heading text-gray-800">Violation Log</h2>
            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <span class="block text-sm font-bold text-gray-800">{{ Auth::user()->name }}</span>
                    <span class="block text-xs text-brand font-bold uppercase tracking-wider">Super Admin</span>
                </div>
                <img src="{{ asset('assets/imgs/customer01.jpg') }}" alt="Profile" class="w-10 h-10 rounded-full border-2 border-gray-200 shadow-sm object-cover">
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 md:p-8">
            <div class="max-w-7xl mx-auto animate-[fadeIn_0.5s_ease-out]">

                {{-- Header --}}
                <div class="flex flex-col md:flex-row justify-between items-end mb-6 gap-6 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <div>
                        <a href="{{ route('admin.ujian.hasil', $ujian->id) }}" class="inline-flex items-center gap-2 text-gray-400 hover:text-brand font-bold transition mb-3 text-sm">
                            <i class="fas fa-arrow-left"></i> Kembali ke Hasil
                        </a>
                        <h1 class="text-2xl font-bold font-heading text-gray-800">Violation Log: {{ $user->name }}</h1>
                        <p class="text-gray-500 text-sm mt-1">{{ $ujian->nama_ujian }} | {{ $user->email }}</p>
                    </div>

                    <div class="flex gap-6 divide-x divide-gray-100">
                        <div class="text-right px-4">
                            <span class="block text-[10px] text-gray-400 uppercase font-bold tracking-widest">Total Events</span>
                            <span class="text-3xl font-bold text-gray-800">{{ $events->count() }}</span>
                        </div>
                        <div class="text-right px-4">
                            <span class="block text-[10px] text-gray-400 uppercase font-bold tracking-widest">Counted</span>
                            <span class="text-3xl font-bold text-red-600">{{ $events->where('counted', true)->count() }}</span>
                        </div>
                        <div class="text-right px-4">
                            <span class="block text-[10px] text-gray-400 uppercase font-bold tracking-widest">Skipped</span>
                            <span class="text-3xl font-bold text-gray-400">{{ $events->where('counted', false)->count() }}</span>
                        </div>
                    </div>
                </div>

                {{-- Device info --}}
                @php
                    $firstUa = $events->first()?->user_agent ?? '';
                    $deviceSummary = 'Unknown';
                    if (str_contains($firstUa, 'iPhone')) $deviceSummary = 'iPhone / Safari';
                    elseif (str_contains($firstUa, 'Android')) {
                        $deviceSummary = str_contains($firstUa, 'Chrome') ? 'Android / Chrome' : 'Android';
                    }
                    elseif (str_contains($firstUa, 'Mac')) $deviceSummary = str_contains($firstUa, 'Chrome') ? 'Mac / Chrome' : 'Mac / Safari';
                    elseif (str_contains($firstUa, 'Windows')) $deviceSummary = 'Windows / ' . (str_contains($firstUa, 'Chrome') ? 'Chrome' : (str_contains($firstUa, 'Firefox') ? 'Firefox' : 'Edge'));
                    elseif (str_contains($firstUa, 'Linux')) $deviceSummary = 'Linux / Chrome';
                @endphp
                @if($events->isNotEmpty())
                <div class="mb-6 bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex items-center gap-3 text-sm">
                    <i class="fas fa-mobile-alt text-gray-400"></i>
                    <span class="font-bold text-gray-600">Device:</span>
                    <span class="text-gray-500">{{ $deviceSummary }}</span>
                    <span class="text-gray-300 mx-2">|</span>
                    <span class="font-bold text-gray-600">Sessions:</span>
                    <span class="text-gray-500">{{ $events->pluck('page_session_id')->unique()->count() }}</span>
                </div>
                @endif

                {{-- Grouped by page_session_id --}}
                @php
                    $grouped = $events->groupBy('page_session_id');
                @endphp

                @forelse($grouped as $sessionId => $sessionEvents)
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-6">
                    <div class="p-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                        <h3 class="font-bold text-gray-800 flex items-center gap-2 text-sm">
                            <i class="fas fa-fingerprint text-brand"></i>
                            Session: <span class="font-mono text-xs text-gray-500">{{ $sessionId ? substr($sessionId, 0, 12) . '...' : 'legacy' }}</span>
                        </h3>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="text-gray-400">{{ $sessionEvents->count() }} events</span>
                            <span class="px-2 py-0.5 rounded bg-red-50 text-red-600 font-bold">{{ $sessionEvents->where('counted', true)->count() }} counted</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase text-gray-500 font-bold tracking-wider">
                                    <th class="px-4 py-3 w-12 text-center">#</th>
                                    <th class="px-4 py-3">Waktu</th>
                                    <th class="px-4 py-3">Event Type</th>
                                    <th class="px-4 py-3">Trigger</th>
                                    <th class="px-4 py-3">Visibility</th>
                                    <th class="px-4 py-3 text-center">Hidden (ms)</th>
                                    <th class="px-4 py-3 text-center">Int. Nav</th>
                                    <th class="px-4 py-3 text-center">Counted</th>
                                    <th class="px-4 py-3">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($sessionEvents as $i => $event)
                                <tr class="hover:bg-yellow-50/20 transition {{ $event->counted ? '' : 'opacity-50' }}">
                                    <td class="px-4 py-3 font-bold text-gray-400 text-center">{{ $i + 1 }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">
                                        {{ $event->received_at ? $event->received_at->format('H:i:s.v') : '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($event->event_type)
                                            <span class="px-2 py-0.5 rounded text-xs font-bold
                                                {{ $event->event_type === 'exit_candidate' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $event->event_type }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded text-xs font-bold
                                            {{ $event->trigger === 'visibilitychange' ? 'bg-blue-100 text-blue-700' :
                                               ($event->trigger === 'pagehide' ? 'bg-purple-100 text-purple-700' :
                                               ($event->trigger === 'blur' ? 'bg-orange-100 text-orange-700' :
                                               ($event->trigger === 'exit_candidate' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600'))) }}">
                                            {{ $event->trigger ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600">{{ $event->visibility_state ?? '-' }}</td>
                                    <td class="px-4 py-3 text-center font-mono text-xs">
                                        @if($event->hidden_duration_ms)
                                            <span class="{{ $event->hidden_duration_ms >= config('exam.hidden_threshold_ms') ? 'text-red-600 font-bold' : 'text-gray-400' }}">
                                                {{ number_format($event->hidden_duration_ms) }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($event->internal_navigation)
                                            <span class="inline-flex w-6 h-6 rounded-full bg-blue-100 text-blue-600 items-center justify-center text-xs font-bold" title="Internal navigation (save/next/finish)"><i class="fas fa-arrows-alt-h"></i></span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($event->counted)
                                            <span class="inline-flex w-6 h-6 rounded-full bg-red-100 text-red-600 items-center justify-center text-xs font-bold"><i class="fas fa-check"></i></span>
                                        @else
                                            <span class="inline-flex w-6 h-6 rounded-full bg-gray-100 text-gray-400 items-center justify-center text-xs"><i class="fas fa-minus"></i></span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-xs font-medium
                                            {{ $event->decision_reason === 'counted' ? 'text-red-600' :
                                               ($event->decision_reason === 'cooldown' ? 'text-yellow-600' :
                                               ($event->decision_reason === 'internal_navigation' ? 'text-blue-600' :
                                               ($event->decision_reason === 'no_interaction' ? 'text-purple-600' :
                                               ($event->decision_reason === 'duplicate_event_id' ? 'text-cyan-600' :
                                               ($event->decision_reason === 'hidden_cycle_duplicate' ? 'text-indigo-600' : 'text-gray-400'))))) }}">
                                            {{ $event->decision_reason ?? '-' }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-16 text-center">
                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-300">
                        <i class="fas fa-shield-alt text-3xl"></i>
                    </div>
                    <h4 class="text-gray-500 font-bold">Belum Ada Event</h4>
                    <p class="text-gray-400 text-sm">Tidak ada violation event tercatat untuk siswa ini.</p>
                </div>
                @endforelse

            </div>
        </main>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('sidebar-toggle');
            const overlay = document.getElementById('sidebar-overlay');
            function toggleSidebar() {
                if (sidebar.classList.contains('-translate-x-full')) {
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('translate-x-0');
                    overlay.classList.remove('hidden');
                    setTimeout(() => { overlay.classList.remove('opacity-0'); overlay.classList.add('opacity-100'); }, 10);
                } else {
                    sidebar.classList.remove('translate-x-0');
                    sidebar.classList.add('-translate-x-full');
                    overlay.classList.remove('opacity-100');
                    overlay.classList.add('opacity-0');
                    setTimeout(() => { overlay.classList.add('hidden'); }, 300);
                }
            }
            if (toggleBtn) toggleBtn.addEventListener('click', (e) => { e.stopPropagation(); toggleSidebar(); });
            if (overlay) overlay.addEventListener('click', toggleSidebar);
        });
    </script>
</body>
</html>
