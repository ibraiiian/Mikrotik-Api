@extends('layouts.app')

@section('title', 'AI Network Assistant - NOC System')
@section('title_header', 'AI Network Troubleshooting Assistant & Root Cause Analysis')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- AI Diagnostic Form Panel -->
    <div class="bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-4">
        <div class="flex items-center space-x-3 border-b border-slate-800 pb-3">
            <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 flex items-center justify-center text-xl">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div>
                <h3 class="font-extrabold text-white text-sm">AI Network Diagnostics</h3>
                <p class="text-xs text-slate-400">Analisis otomatis bukti telemetry & akar masalah</p>
            </div>
        </div>

        <form id="aiDiagnoseForm" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Pilih Target Router MikroTik *</label>
                <select id="ai_device_id" name="device_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500">
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->ip }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase mb-1">Pertanyaan / Gejala Keluhan (Opsional)</label>
                <textarea id="ai_user_query" name="user_query" rows="4" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:outline-none focus:border-cyan-500" placeholder="Contoh: Kenapa internet di cabang ini lambat dan packet loss?"></textarea>
            </div>

            <button type="button" onclick="runAiDiagnosis()" class="w-full py-2.5 bg-gradient-to-r from-cyan-600 to-blue-600 hover:from-cyan-500 hover:to-blue-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-cyan-600/30 transition flex items-center justify-center">
                <i class="fa-solid fa-wand-magic-sparkles mr-2" id="aiBtnIcon"></i> Jalankan Diagnosa AI
            </button>
        </form>
    </div>

    <!-- AI Output & Analysis Results Panel -->
    <div class="lg:col-span-2 bg-slate-900/90 p-6 rounded-2xl border border-slate-800 shadow-xl space-y-6">
        <div id="aiEmptyState" class="text-center py-16 text-slate-500 space-y-2">
            <i class="fa-solid fa-robot text-4xl text-cyan-500/40 mb-2"></i>
            <h4 class="font-bold text-slate-300 text-sm">AI Network Assistant Siap Membantu</h4>
            <p class="text-xs text-slate-500 max-w-sm mx-auto">Pilih perangkat router di sebelah kiri dan klik <strong>Jalankan Diagnosa AI</strong> untuk menganalisis telemetry dan menentukan kemungkinan akar masalah.</p>
        </div>

        <div id="aiResultsContainer" class="hidden space-y-6">
            <!-- Problem Header -->
            <div class="p-4 rounded-xl bg-slate-950 border border-cyan-500/40 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-extrabold uppercase text-cyan-400 tracking-wider">AI Problem Summary</span>
                    <span id="aiConfidenceBadge" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                        CONFIDENCE: HIGH
                    </span>
                </div>
                <h3 class="text-base font-extrabold text-white" id="aiProblemTitle"></h3>
                <p class="text-xs text-slate-400" id="aiTimestamp"></p>
            </div>

            <!-- Evidence List -->
            <div>
                <h4 class="font-extrabold text-white text-xs uppercase mb-2 flex items-center">
                    <i class="fa-solid fa-magnifying-glass-chart text-cyan-400 mr-2"></i> Telemetry Evidence (Bukti Telemetri)
                </h4>
                <ul class="space-y-1 text-xs text-slate-300 font-mono bg-slate-950 p-3 rounded-xl border border-slate-800" id="aiEvidenceList"></ul>
            </div>

            <!-- Possible Causes -->
            <div>
                <h4 class="font-extrabold text-white text-xs uppercase mb-2 flex items-center">
                    <i class="fa-solid fa-circle-nodes text-amber-400 mr-2"></i> Possible Causes (Akar Masalah)
                </h4>
                <ul class="space-y-1 text-xs text-slate-300 bg-slate-950 p-3 rounded-xl border border-slate-800" id="aiCausesList"></ul>
            </div>

            <!-- Recommended Checks & Actions -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="font-extrabold text-white text-xs uppercase mb-2 flex items-center">
                        <i class="fa-solid fa-list-check text-indigo-400 mr-2"></i> Recommended Checks
                    </h4>
                    <div class="bg-slate-950 p-3 rounded-xl border border-slate-800 text-xs text-slate-300 space-y-1" id="aiChecksList"></div>
                </div>

                <div>
                    <h4 class="font-extrabold text-white text-xs uppercase mb-2 flex items-center">
                        <i class="fa-solid fa-shield-check text-emerald-400 mr-2"></i> Recommended Action
                    </h4>
                    <div class="bg-slate-950 p-3 rounded-xl border border-slate-800 text-xs text-emerald-400 font-semibold space-y-1" id="aiActionsList"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function runAiDiagnosis() {
        const icon = document.getElementById('aiBtnIcon');
        const emptyState = document.getElementById('aiEmptyState');
        const results = document.getElementById('aiResultsContainer');

        icon.classList.add('fa-spin');

        const deviceId = document.getElementById('ai_device_id').value;
        const userQuery = document.getElementById('ai_user_query').value;

        fetch('{{ route("ai-assistant.diagnose") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ device_id: deviceId, user_query: userQuery })
        })
        .then(res => res.json())
        .then(data => {
            icon.classList.remove('fa-spin');
            if (data.success) {
                emptyState.classList.add('hidden');
                results.classList.remove('hidden');

                const a = data.analysis;
                document.getElementById('aiProblemTitle').innerText = a.problem_title;
                document.getElementById('aiTimestamp').innerText = 'Waktu Analisis: ' + a.timestamp;
                document.getElementById('aiConfidenceBadge').innerText = 'CONFIDENCE: ' + a.confidence;

                // Evidence
                let evHtml = '';
                a.evidence.forEach(item => { evHtml += `<li>• ${item}</li>`; });
                document.getElementById('aiEvidenceList').innerHTML = evHtml;

                // Causes
                let causeHtml = '';
                a.possible_causes.forEach(item => { causeHtml += `<li>• ${item}</li>`; });
                document.getElementById('aiCausesList').innerHTML = causeHtml;

                // Checks
                let checkHtml = '';
                a.recommended_checks.forEach(item => { checkHtml += `<p>${item}</p>`; });
                document.getElementById('aiChecksList').innerHTML = checkHtml;

                // Actions
                let actHtml = '';
                a.recommended_actions.forEach(item => { actHtml += `<p>✓ ${item}</p>`; });
                document.getElementById('aiActionsList').innerHTML = actHtml;
            }
        })
        .catch(err => {
            icon.classList.remove('fa-spin');
            alert('Gagal menghubungi AI Troubleshooting engine.');
        });
    }
</script>
@endpush
