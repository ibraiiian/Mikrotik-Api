@extends('layouts.app')

@section('title', 'Auto Discovery - NOC System')
@section('title_header', 'Auto Discovery Perangkat MikroTik (IP Range Scan)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- IP Scan Form -->
    <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
        <h3 class="font-extrabold text-white text-sm">Scan Range IP Jaringan</h3>
        <p class="text-xs text-slate-400">Scan soket API (Port 8728) secara aman tanpa menggangu kestabilan jaringan.</p>

        <form action="{{ route('discovery.scan') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">IP Range *</label>
                <input type="text" name="ip_range" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white font-mono focus:outline-none focus:border-cyan-500" placeholder="192.168.10.1-192.168.10.254">
                <span class="text-[10px] text-slate-500 mt-1 block">Maksimal 254 IP per pemindaian</span>
            </div>

            <button type="submit" class="w-full py-2.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center">
                <i class="fa-solid fa-radar mr-2"></i> Jalankan Auto Discovery
            </button>
        </form>
    </div>

    <!-- Discovery Logs Table -->
    <div class="lg:col-span-2 bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-6 border-b border-slate-800">
            <h3 class="font-extrabold text-white text-sm">Riwayat Pemindaian Auto Discovery</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <th class="py-3 px-6">Waktu Scan</th>
                        <th class="py-3 px-4">IP Range Target</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Jumlah Ditemukan</th>
                        <th class="py-3 px-4">Dijalankan Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($discoveries as $disc)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-6 font-mono text-slate-400">{{ $disc->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">{{ $disc->ip_range }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">{{ $disc->status }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-extrabold text-white">{{ $disc->discovered_count }} Router</td>
                            <td class="py-3.5 px-4 text-slate-400">{{ $disc->runner->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500 text-xs">Belum ada riwayat pemindaian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
