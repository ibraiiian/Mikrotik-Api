<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Incident;
use App\Models\InternetMonitor;
use App\Models\MikrotikDevice;

class AiTroubleshootingService
{
    /**
     * Analyze telemetry metrics and generate AI troubleshooting diagnosis
     */
    public function analyzeNetworkIssue(MikrotikDevice $device, string $userQuery = ''): array
    {
        $cpu = $device->cpu_load;
        $mem = $device->memory_usage;
        $disk = $device->disk_usage;
        $status = $device->status;

        $recentSla = InternetMonitor::where('device_id', $device->id)
            ->orderBy('recorded_at', 'desc')
            ->first();

        $latency = $recentSla ? $recentSla->ping_ms : 0;
        $packetLoss = $recentSla ? $recentSla->packet_loss_pct : 0;

        $downInterfaces = $device->interfaces()->where('status', 'DOWN')->pluck('name')->toArray();
        $openAlertsCount = Alert::where('device_id', $device->id)->where('status', 'OPEN')->count();
        $openIncidents = Incident::where('device_id', $device->id)->whereIn('status', ['OPEN', 'INVESTIGATING'])->get();

        $evidence = [];
        $possibleCauses = [];
        $recommendedChecks = [];
        $recommendedActions = [];
        $confidence = 'HIGH';
        $problemTitle = 'Kondisi Jaringan Normal';

        // 1. Evaluate WAN & Internet Availability
        if ($status === 'OFFLINE') {
            $problemTitle = "Router MikroTik {$device->name} Unreachable / Offline";
            $confidence = 'HIGH';
            $evidence[] = "RouterOS API Socket timeout pada IP {$device->ip}.";
            $evidence[] = "Status perangkat di database: OFFLINE.";
            $possibleCauses[] = "Kabel power router terlepas atau pasokan listrik padam.";
            $possibleCauses[] = "Port Ethernet WAN/LAN terputus atau IP Gateway terubah.";
            $recommendedChecks[] = "1. Periksa indikator LED fisik dan pasokan listrik router.";
            $recommendedChecks[] = "2. Lakukan PING manual ke IP {$device->ip} dari konsol server NOC.";
            $recommendedChecks[] = "3. Periksa status switch dan modul SFP uplink ke router.";
            $recommendedActions[] = "Restart router secara fisik atau hubungi tim teknisi di lokasi ({$device->location}).";
        } elseif ($packetLoss > 30) {
            $problemTitle = "Packet Loss Tinggi ({$packetLoss}%) pada Koneksi WAN Router {$device->name}";
            $confidence = 'HIGH';
            $evidence[] = "Packet Loss terdeteksi sebesar {$packetLoss}% ke target PING DNS.";
            $evidence[] = "Latency meningkat ke {$latency} ms.";
            $possibleCauses[] = "Gangguan atau kongesti pada jaringan ISP Upstream.";
            $possibleCauses[] = "Kabel utp / kabel FO WAN mengalami pembengkokan atau degradation.";
            $recommendedChecks[] = "1. Uji PING dari terminal MikroTik ke IP Gateway ISP.";
            $recommendedChecks[] = "2. Periksa grafik RX/TX bandwidth pada interface WAN.";
            $recommendedChecks[] = "3. Periksa log drop / error paket pada interface WAN.";
            $recommendedActions[] = "Hubungi Helpdesk ISP jika IP Gateway normal tetapi internet loss. Buat tiket insiden ISP.";
        } elseif ($cpu > 85) {
            $problemTitle = "Penggunaan CPU High Load ({$cpu}%) pada Router {$device->name}";
            $confidence = 'HIGH';
            $evidence[] = "CPU Load mencapai {$cpu}%.";
            $evidence[] = "Terdapat {$openAlertsCount} alert aktif pada sistem NOC.";
            $possibleCauses[] = "Serangan SYN Flood / DDoS / Port Scan pada router.";
            $possibleCauses[] = "Terdapat script loop, DNS flood, atau rule firewall yang tidak efisien.";
            $recommendedChecks[] = "1. Buka Tool Profile RouterOS (/tool profile) untuk melihat proses pemakan CPU terbesar.";
            $recommendedChecks[] = "2. Periksa daftar koneksi aktif (/ip firewall connection).";
            $recommendedChecks[] = "3. Cek traffic spike pada interface LAN.";
            $recommendedActions[] = "Terapkan template 'Basic Security Firewall' untuk drop koneksi invalid dan ICMP flood.";
        } elseif (!empty($downInterfaces)) {
            $ifList = implode(', ', $downInterfaces);
            $problemTitle = "Terdapat Antarmuka Jaringan Down ({$ifList}) pada Router {$device->name}";
            $confidence = 'MEDIUM';
            $evidence[] = "Interface [{$ifList}] berstatus DOWN.";
            $possibleCauses[] = "Kabel terlepas, perangkat switch/AP lawan mati, atau port di-disable.";
            $recommendedChecks[] = "1. Periksa fisik konektor RJ45/SFP pada port {$ifList}.";
            $recommendedChecks[] = "2. Cek konfigurasi port /interface print.";
            $recommendedActions[] = "Aktifkan interface atau ganti kabel patch cord.";
        } else {
            $evidence[] = "CPU: {$cpu}%, Memory: {$mem}%, Disk: {$disk}%.";
            $evidence[] = "Latency SLA: {$latency} ms, Packet Loss: {$packetLoss}%.";
            $possibleCauses[] = "Tidak terdeteksi kelainan kritis pada telemetry router.";
            $recommendedChecks[] = "1. Monitor grafik traffic secara berkala.";
            $recommendedChecks[] = "2. Jalankan prapemeriksaan auto-diagnostic.";
            $recommendedActions[] = "Pertahankan konfigurasi saat ini.";
        }

        return [
            'device_id'           => $device->id,
            'device_name'         => $device->name,
            'user_query'          => $userQuery,
            'problem_title'       => $problemTitle,
            'confidence'          => $confidence,
            'evidence'            => $evidence,
            'possible_causes'     => $possibleCauses,
            'recommended_checks'  => $recommendedChecks,
            'recommended_actions' => $recommendedActions,
            'open_incidents'      => $openIncidents,
            'timestamp'           => now()->format('Y-m-d H:i:s'),
        ];
    }
}
