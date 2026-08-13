<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Absensi WiFi MikroTik')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass-header {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans">
    <div class="min-h-screen flex flex-col md:flex-row">
        <!-- Sidebar Navigation -->
        <aside class="w-full md:w-64 bg-slate-900 text-slate-300 flex-shrink-0 flex flex-col justify-between shadow-xl">
            <div>
                <!-- Brand Logo & Header -->
                <div class="h-16 flex items-center px-6 border-b border-slate-800 bg-slate-950/40">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-600 to-blue-500 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-indigo-500/30">
                        <i class="fa-solid fa-wifi"></i>
                    </div>
                    <div class="ml-3">
                        <h1 class="font-bold text-white tracking-wide text-base leading-tight">Absensi WiFi</h1>
                        <p class="text-xs text-indigo-400 font-medium">Integrasi MikroTik API</p>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="mt-4 px-3 space-y-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-gauge-high w-6 text-center text-base"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('pegawai.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('pegawai.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-users w-6 text-center text-base"></i>
                        <span>Manajemen Pegawai</span>
                    </a>

                    <a href="{{ route('absensi.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('absensi.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-calendar-check w-6 text-center text-base"></i>
                        <span>Data Absensi</span>
                    </a>

                    <a href="{{ route('monitoring.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('monitoring.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-tower-cell w-6 text-center text-base"></i>
                        <span>Monitoring WiFi</span>
                        <span class="ml-auto inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-400">Live</span>
                    </a>

                    <a href="{{ route('laporan.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('laporan.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-chart-line w-6 text-center text-base"></i>
                        <span>Laporan Kehadiran</span>
                    </a>

                    <div class="pt-4 pb-1">
                        <div class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Konfigurasi</div>
                    </div>

                    <a href="{{ route('mikrotik.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('mikrotik.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-router w-6 text-center text-base"></i>
                        <span>Router MikroTik</span>
                    </a>

                    <a href="{{ route('settings.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('settings.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-sliders w-6 text-center text-base"></i>
                        <span>Pengaturan Sistem</span>
                    </a>
                </nav>
            </div>

            <!-- Footer & Logout -->
            <div class="p-4 border-t border-slate-800">
                <div class="flex items-center mb-3">
                    <img class="h-9 w-9 rounded-full bg-slate-700 border border-slate-600 object-cover" src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'Admin') }}&background=6366f1&color=fff" alt="Avatar">
                    <div class="ml-3 truncate">
                        <p class="text-sm font-medium text-white truncate">{{ Auth::user()->name ?? 'Admin' }}</p>
                        <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email ?? 'admin@example.com' }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center px-3 py-2 text-xs font-semibold rounded-lg text-rose-400 hover:bg-rose-500/10 border border-rose-500/20 transition">
                        <i class="fa-solid fa-right-from-bracket mr-2"></i> Keluar / Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Top Navbar -->
            <header class="h-16 glass-header border-b border-slate-200 sticky top-0 z-30 flex items-center justify-between px-6">
                <div class="flex items-center space-x-3">
                    <h2 class="text-lg font-bold text-slate-900">@yield('title_header', 'Dashboard')</h2>
                </div>

                <div class="flex items-center space-x-4">
                    <!-- Quick Manual Sync Button -->
                    <button onclick="triggerManualSync()" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition">
                        <i class="fa-solid fa-rotate mr-1.5" id="syncIcon"></i> Sinkronkan MikroTik
                    </button>

                    <!-- Date & Time Banner -->
                    <div class="text-xs text-right hidden sm:block">
                        <p class="font-semibold text-slate-700">{{ now()->translatedFormat('l, d F Y') }}</p>
                        <p class="text-slate-500 font-mono" id="realtimeClock">{{ now()->format('H:i:s') }} WIB</p>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Body -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- Toast Flash Feedback Alerts -->
                @if(session('success'))
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-500 text-lg mr-3"></i>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg mr-3"></i>
                        <span class="text-sm font-medium">{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <!-- Realtime Clock & Sync AJAX JavaScript -->
    <script>
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
            const clockEl = document.getElementById('realtimeClock');
            if (clockEl) clockEl.innerText = timeString;
        }
        setInterval(updateClock, 1000);

        function triggerManualSync() {
            const syncIcon = document.getElementById('syncIcon');
            if (syncIcon) syncIcon.classList.add('fa-spin');

            fetch('{{ route("api.attendance.sync") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (data.success) {
                    alert('✓ ' + data.message);
                    window.location.reload();
                } else {
                    alert('✗ Gagal Sync: ' + data.message);
                }
            })
            .catch(err => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                alert('Gagal menghubungi server untuk sinkronisasi.');
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
