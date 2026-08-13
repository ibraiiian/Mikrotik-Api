<?php

namespace App\Services;

use App\Models\InternetMonitor;
use App\Models\MikrotikDevice;
use Exception;
use Illuminate\Support\Facades\Log;

class InternetSlaService
{
    protected $api;

    public function __construct(MikrotikRouterosApi $api)
    {
        $this->api = $api;
    }

    /**
     * Measure Internet SLA & Ping targets
     */
    public function monitorInternet(MikrotikDevice $device, array $targets = ['1.1.1.1', '8.8.8.8']): array
    {
        $results = [];

        try {
            $this->api->connect($device->ip, $device->username, $device->password, $device->port, $device->api_ssl, 2);

            foreach ($targets as $target) {
                // Execute routeros /ping count=3
                $pingRes = $this->api->comm('/ping', [
                    'address' => $target,
                    'count'   => '3',
                ]);

                $sent = 3;
                $received = 0;
                $totalTime = 0;

                foreach ($pingRes as $p) {
                    if (isset($p['received']) && (int)$p['received'] > 0) {
                        $received += (int)$p['received'];
                    } elseif (isset($p['time'])) {
                        $received++;
                        // format ms
                        $msStr = str_replace('ms', '', $p['time']);
                        $totalTime += (float) $msStr;
                    }
                }

                $lossPct = round((($sent - $received) / $sent) * 100, 2);
                $avgLatency = $received > 0 ? round($totalTime / $received, 2) : 999;

                $status = 'ONLINE';
                if ($lossPct >= 50 || $received === 0) {
                    $status = 'CRITICAL';
                } elseif ($lossPct >= 20 || $avgLatency > 120) {
                    $status = 'WARNING';
                }

                $mon = InternetMonitor::create([
                    'device_id'       => $device->id,
                    'target_host'     => $target,
                    'ping_ms'         => $avgLatency,
                    'packet_loss_pct' => $lossPct,
                    'status'          => $status,
                    'recorded_at'     => now(),
                ]);

                $results[] = [
                    'target'      => $target,
                    'latency_ms'  => $avgLatency,
                    'packet_loss' => $lossPct,
                    'status'      => $status,
                ];
            }

            $this->api->disconnect();

            return [
                'success' => true,
                'data'    => $results,
            ];
        } catch (Exception $e) {
            Log::error("Internet SLA Monitor Error [{$device->name}]: " . $e->getMessage());

            // Record offline status for local target
            foreach ($targets as $target) {
                InternetMonitor::create([
                    'device_id'       => $device->id,
                    'target_host'     => $target,
                    'ping_ms'         => 999,
                    'packet_loss_pct' => 100,
                    'status'          => 'OFFLINE',
                    'recorded_at'     => now(),
                ]);
            }

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data'    => [],
            ];
        }
    }
}
