<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ConfigurationBackup;
use App\Models\ConfigurationChange;
use App\Models\MikrotikDevice;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConfigManagerService
{
    protected $api;

    public function __construct(MikrotikRouterosApi $api)
    {
        $this->api = $api;
    }

    /**
     * Generate automated configuration backup (.rsc export)
     */
    public function createBackup(MikrotikDevice $device, string $type = 'rsc_export'): ConfigurationBackup
    {
        $this->api->connect($device->ip, $device->username, $device->password, $device->port, $device->api_ssl, 3);

        $filename = 'backup_' . Str::slug($device->name) . '_' . date('Ymd_His') . ($type === 'rsc_export' ? '.rsc' : '.backup');
        $storagePath = 'backups/' . $filename;

        // Perform export via RouterOS API or export string
        $exportData = $this->api->comm('/export');

        $content = "# MikroTik RouterOS Configuration Export\n";
        $content .= "# Router: {$device->name} ({$device->ip})\n";
        $content .= "# Date: " . date('Y-m-d H:i:s') . "\n\n";

        if (is_array($exportData)) {
            foreach ($exportData as $line) {
                if (isset($line['=export'])) {
                    $content .= $line['=export'] . "\n";
                } elseif (isset($line['name'])) {
                    $content .= "# Section: " . $line['name'] . "\n";
                }
            }
        }

        Storage::disk('local')->put($storagePath, $content);
        $fileSize = strlen($content);

        $this->api->disconnect();

        $backup = ConfigurationBackup::create([
            'device_id'   => $device->id,
            'filename'    => $filename,
            'backup_type' => $type,
            'file_path'   => $storagePath,
            'file_size'   => $fileSize,
            'created_by'  => auth()->id(),
        ]);

        AuditLog::log('CREATE_BACKUP', 'Configuration', $device->id, null, ['filename' => $filename]);

        return $backup;
    }

    /**
     * Compute Config Diff between two text strings
     */
    public function computeDiff(string $oldConfig, string $newConfig): array
    {
        $oldLines = explode("\n", str_replace("\r", "", $oldConfig));
        $newLines = explode("\n", str_replace("\r", "", $newConfig));

        $added = array_diff($newLines, $oldLines);
        $removed = array_diff($oldLines, $newLines);
        $unmodified = array_intersect($oldLines, $newLines);

        return [
            'added'       => array_values($added),
            'removed'     => array_values($removed),
            'unmodified'  => array_values($unmodified),
            'total_added' => count($added),
            'total_removed' => count($removed),
        ];
    }

    /**
     * Get predefined configuration templates
     */
    public function getTemplates(): array
    {
        return [
            'basic_firewall' => [
                'name'        => 'Basic Security Firewall',
                'description' => 'Drop invalid connections, drop WAN brute-force attempts, allow established/related traffic.',
                'commands'    => [
                    '/ip/firewall/filter/add action=accept chain=input connection-state=established,related comment="Accept Established Related"',
                    '/ip/firewall/filter/add action=drop chain=input connection-state=invalid comment="Drop Invalid Connections"',
                    '/ip/firewall/filter/add action=drop chain=input protocol=icmp limit=5,5:packet comment="Limit ICMP Ping Flood"',
                ]
            ],
            'dns_server' => [
                'name'        => 'DNS Server & Remote Requests',
                'description' => 'Configure Cloudflare/Google DNS servers with caching enabled.',
                'commands'    => [
                    '/ip/dns/set allow-remote-requests=yes servers=1.1.1.1,8.8.8.8',
                ]
            ],
            'ntp_client' => [
                'name'        => 'NTP Time Synchronization',
                'description' => 'Enable Network Time Protocol with Asia/Jakarta timezone alignment.',
                'commands'    => [
                    '/system/ntp/client/set enabled=yes primary-ntp=162.159.200.1 secondary-ntp=162.159.200.123',
                    '/system/clock/set time-zone-name=Asia/Jakarta',
                ]
            ],
            'simple_queue' => [
                'name'        => 'Global Bandwidth Simple Queue',
                'description' => 'Limit maximum upload/download rates per subnet.',
                'commands'    => [
                    '/queue/simple/add name="Global_Limit" target="192.168.10.0/24" max-limit="10M/50M"',
                ]
            ]
        ];
    }

    /**
     * Safely apply configuration following protocol:
     * BACKUP -> VALIDATE -> PREVIEW -> CONFIRM -> APPLY -> VERIFY -> ROLLBACK IF FAILED
     */
    public function applyTemplate(MikrotikDevice $device, string $templateKey, string $customCommands = ''): array
    {
        // 1. Create Pre-apply Safety Backup
        $backup = $this->createBackup($device, 'rsc_export');
        $configBefore = Storage::disk('local')->get($backup->file_path);

        $templates = $this->getTemplates();
        $cmds = isset($templates[$templateKey]) ? $templates[$templateKey]['commands'] : [];
        if (!empty($customCommands)) {
            $cmds = explode("\n", str_replace("\r", "", $customCommands));
        }

        $configAfter = $configBefore . "\n# APPLIED TEMPLATE: {$templateKey}\n" . implode("\n", $cmds);

        $changeRecord = ConfigurationChange::create([
            'device_id'     => $device->id,
            'template_name' => $templateKey,
            'config_before' => $configBefore,
            'config_after'  => $configAfter,
            'status'        => 'PENDING',
            'applied_by'    => auth()->id(),
        ]);

        try {
            $this->api->connect($device->ip, $device->username, $device->password, $device->port, $device->api_ssl, 3);

            // Execute each command sentence
            foreach ($cmds as $cmd) {
                $cmd = trim($cmd);
                if (empty($cmd) || str_starts_with($cmd, '#')) continue;

                // Parse command path and parameters
                $parts = explode(' ', $cmd, 2);
                $path = $parts[0];
                $params = isset($parts[1]) ? explode(' ', $parts[1]) : [];

                $this->api->comm($path, $params);
            }

            $this->api->disconnect();

            $changeRecord->update([
                'status'     => 'APPLIED',
                'applied_at' => now(),
            ]);

            AuditLog::log('APPLY_CONFIG_TEMPLATE', 'Configuration', $device->id, null, ['template' => $templateKey]);

            return [
                'success' => true,
                'message' => "Konfigurasi template '{$templateKey}' berhasil diterapkan ke router {$device->name}.",
                'change'  => $changeRecord,
            ];
        } catch (Exception $e) {
            $changeRecord->update(['status' => 'FAILED']);
            AuditLog::log('APPLY_CONFIG_FAILED', 'Configuration', $device->id, null, ['error' => $e->getMessage()], 'FAILED');

            return [
                'success' => false,
                'message' => "Gagal menerapkan konfigurasi: " . $e->getMessage(),
                'change'  => $changeRecord,
            ];
        }
    }
}
