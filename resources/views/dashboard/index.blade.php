@extends('layouts.app')

@section('title', 'Dashboard - Absensi MikroTik')
@section('title_header', 'Dashboard Absensi WiFi')

@section('content')
<!-- Connection Status Banner -->
<div class="p-4 rounded-2xl {{ $mikrotikStatus['success'] ? 'bg-emerald-50 border border-emerald-200' : 'bg-rose-50 border border-rose-200' }} flex items-center justify-between shadow-sm">
    <div class="flex items-center space-x-3">
        <div class="w-10 h-10 rounded-xl {{ $mikrotikStatus['success'] ? 'bg-emerald-500' : 'bg-rose-500' }} text-white flex items-center justify-center text-lg shadow-md">
            <i class="fa-solid {{ $mikrotikStatus['success'] ? 'fa-router' : 'fa-triangle-exclamation' }}"></i>
        </div>
        <div>
            <h3 class="font-bold text-sm text-slate-900">Status Router MikroTik</h3>
            <p class="text-xs {{ $mikrotikStatus['success'] ? 'text-emerald-700' : 'text-rose-700' }} font-medium">
                {{ $mikrotikStatus['message'] }}
            </p>
        </div>
    </div>
    <div>
        <a href="{{ route('mikrotik.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition shadow-sm">
            <i class="fa-solid fa-gear mr-1"></i> Pengaturan Router
        </a>
    </div>
</div>

<!-- Metric Overview Cards -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
    <!-- Total Pegawai -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500 mb-2">
            <span class="text-xs font-semibold uppercase tracking-wider">Total Pegawai</span>
            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm"><i class="fa-solid fa-users"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-slate-900">{{ number_format($totalPegawai) }}</div>
        <p class="text-xs text-slate-400 mt-1">Pegawai Aktif</p>
    </div>

    <!-- Hadir Hari Ini -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500 mb-2">
            <span class="text-xs font-semibold uppercase tracking-wider">Hadir Hari Ini</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-user-check"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-emerald-600">{{ number_format($hadirHariIni) }}</div>
        <p class="text-xs text-slate-400 mt-1">Tepat & Terlambat</p>
    </div>

    <!-- Belum Hadir -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500 mb-2">
            <span class="text-xs font-semibold uppercase tracking-wider">Belum Hadir</span>
            <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-user-xmark"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-rose-600">{{ number_format($belumHadir) }}</div>
        <p class="text-xs text-slate-400 mt-1">Belum Connect WiFi</p>
    </div>

    <!-- Online WiFi -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500 mb-2">
            <span class="text-xs font-semibold uppercase tracking-wider">Online WiFi</span>
            <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center text-sm"><i class="fa-solid fa-wifi"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-sky-600">{{ number_format($onlineWifiCount) }}</div>
        <p class="text-xs text-slate-400 mt-1">Sesi Active Hotspot</p>
    </div>

    <!-- Terlambat Hari Ini -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500 mb-2">
            <span class="text-xs font-semibold uppercase tracking-wider">Terlambat</span>
            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm"><i class="fa-solid fa-clock"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-amber-600">{{ number_format($terlambatHariIni) }}</div>
        <p class="text-xs text-slate-400 mt-1">Lewat Jam 08:00</p>
    </div>

    <!-- Sudah Pulang -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500 mb-2">
            <span class="text-xs font-semibold uppercase tracking-wider">Sudah Pulang</span>
            <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm"><i class="fa-solid fa-person-walking-arrow-right"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-purple-600">{{ number_format($sudahPulang) }}</div>
        <p class="text-xs text-slate-400 mt-1">Estimasi Pulang</p>
    </div>
</div>

<!-- Attendance Chart & Quick Monitoring -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Chart Absensi Harian -->
    <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Grafik Kehadiran (7 Hari Terakhir)</h3>
                <p class="text-xs text-slate-500">Jumlah pegawai tepat waktu vs terlambat</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="attendanceChart"></canvas>
        </div>
    </div>

    <!-- Status Hotspot Aktif Singkat -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-900 text-base">Perangkat Online</h3>
                <a href="{{ route('monitoring.index') }}" class="text-xs text-indigo-600 hover:underline font-semibold">Lihat Semua</a>
            </div>
            <div class="space-y-3 max-h-56 overflow-y-auto">
                @forelse(array_slice($activeHotspotData, 0, 5) as $active)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <div>
                                <p class="font-semibold text-slate-900">{{ $active['username'] }}</p>
                                <p class="text-slate-500 font-mono text-[10px]">{{ $active['address'] }}</p>
                            </div>
                        </div>
                        <span class="text-slate-400 font-mono">{{ $active['uptime'] }}</span>
                    </div>
                @empty
                    <div class="text-center py-8 text-xs text-slate-400">
                        <i class="fa-solid fa-wifi-slash text-2xl mb-2 text-slate-300"></i>
                        <p>Tidak ada perangkat online saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Daftar Absensi Terbaru Hari Ini -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Absensi Terbaru Hari Ini</h3>
            <p class="text-xs text-slate-500">Log kehadiran terdeteksi melalui koneksi WiFi</p>
        </div>
        <a href="{{ route('absensi.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
            Lihat Semua Absensi <i class="fa-solid fa-arrow-right ml-1"></i>
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3 px-6">Pegawai</th>
                    <th class="py-3 px-4">Divisi</th>
                    <th class="py-3 px-4">Jam Masuk</th>
                    <th class="py-3 px-4">Jam Pulang</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">IP / MAC Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recentAbsensi as $abs)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-6 flex items-center space-x-3">
                            <img src="{{ $abs->pegawai->foto_url ?? '' }}" class="w-8 h-8 rounded-full object-cover border border-slate-200" alt="Avatar">
                            <div>
                                <p class="font-semibold text-slate-900 text-sm">{{ $abs->pegawai->nama ?? 'Pegawai' }}</p>
                                <p class="text-slate-400 text-[11px]">NIP: {{ $abs->pegawai->nip ?? '-' }}</p>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-slate-600">{{ $abs->pegawai->divisi ?? '-' }}</td>
                        <td class="py-3 px-4 font-mono font-semibold text-slate-800">{{ $abs->jam_masuk ?? '-' }}</td>
                        <td class="py-3 px-4 font-mono text-slate-600">{{ $abs->jam_pulang ?? '-' }}</td>
                        <td class="py-3 px-4">
                            @if($abs->status === 'HADIR')
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold text-[10px]">HADIR</span>
                            @elseif($abs->status === 'TERLAMBAT')
                                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold text-[10px]">TERLAMBAT</span>
                            @elseif($abs->status === 'IZIN')
                                <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 font-semibold text-[10px]">IZIN</span>
                            @elseif($abs->status === 'SAKIT')
                                <span class="px-2.5 py-1 rounded-full bg-purple-100 text-purple-800 font-semibold text-[10px]">SAKIT</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-semibold text-[10px]">ALPHA</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 font-mono text-[11px] text-slate-500">
                            {{ $abs->ip_address ?? '-' }}<br>
                            <span class="text-slate-400">{{ $abs->mac_address ?? '-' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                            Belum ada data absensi untuk hari ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartDates),
                datasets: [
                    {
                        label: 'Hadir Tepat Waktu',
                        data: @json($chartHadir),
                        backgroundColor: '#10b981',
                        borderRadius: 6
                    },
                    {
                        label: 'Terlambat',
                        data: @json($chartTerlambat),
                        backgroundColor: '#f59e0b',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    });
</script>
@endpush
