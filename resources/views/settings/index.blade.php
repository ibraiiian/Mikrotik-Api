@extends('layouts.app')

@section('title', 'Pengaturan - Absensi MikroTik')
@section('title_header', 'Pengaturan Aplikasi & Aturan Absensi')

@section('content')
<div class="max-w-4xl mx-auto bg-white p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
    <div class="border-b border-slate-100 pb-4">
        <h2 class="text-lg font-bold text-slate-900">Konfigurasi Aturan Absensi & Profil Perusahaan</h2>
        <p class="text-xs text-slate-500">Atur jam kerja, batas waktu keterlambatan, dan preferensi sistem</p>
    </div>

    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        
        <!-- Section 1: Profil Perusahaan -->
        <div>
            <h3 class="font-bold text-slate-800 text-sm mb-3 flex items-center">
                <i class="fa-solid fa-building text-indigo-500 mr-2"></i> Profil Perusahaan / Instansi
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Nama Perusahaan / Sekolah *</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Logo Perusahaan</label>
                    <input type="file" name="company_logo" accept="image/*" class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Alamat Lengkap</label>
                    <textarea name="company_address" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">{{ old('company_address', $settings['company_address']) }}</textarea>
                </div>
            </div>
        </div>

        <hr class="border-slate-100">

        <!-- Section 2: Aturan Absensi WiFi -->
        <div>
            <h3 class="font-bold text-slate-800 text-sm mb-3 flex items-center">
                <i class="fa-solid fa-clock text-indigo-500 mr-2"></i> Aturan Jam Kerja & Keterlambatan
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Jam Masuk Kerja *</label>
                    <input type="time" name="jam_masuk" value="{{ old('jam_masuk', $settings['jam_masuk']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono">
                    <span class="text-[10px] text-slate-400">Contoh: 08:00</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Jam Pulang Kerja *</label>
                    <input type="time" name="jam_pulang" value="{{ old('jam_pulang', $settings['jam_pulang']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono">
                    <span class="text-[10px] text-slate-400">Contoh: 17:00</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Batas Keterlambatan *</label>
                    <input type="time" name="batas_keterlambatan" value="{{ old('batas_keterlambatan', $settings['batas_keterlambatan']) }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500 font-mono">
                    <span class="text-[10px] text-slate-400">Login setelah jam ini dianggap TERLAMBAT</span>
                </div>
            </div>
        </div>

        <hr class="border-slate-100">

        <!-- Section 3: System & Timezone -->
        <div>
            <h3 class="font-bold text-slate-800 text-sm mb-3 flex items-center">
                <i class="fa-solid fa-globe text-indigo-500 mr-2"></i> Sistem & Zona Waktu
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Interval Sinkronisasi (Menit) *</label>
                    <input type="number" name="sync_interval" value="{{ old('sync_interval', $settings['sync_interval']) }}" min="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                    <span class="text-[10px] text-slate-400">Frekuensi scheduler mengambil data MikroTik (1 = Setiap 1 Menit)</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Zona Waktu (Timezone) *</label>
                    <select name="timezone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-indigo-500">
                        <option value="Asia/Jakarta" {{ $settings['timezone'] === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" {{ $settings['timezone'] === 'Asia/Makassar' ? 'selected' : '' }}>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" {{ $settings['timezone'] === 'Asia/Jayapura' ? 'selected' : '' }}>Asia/Jayapura (WIT)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-600/30 transition">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Semua Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
