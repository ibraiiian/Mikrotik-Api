<?php

namespace App\Http\Controllers;

use App\Models\MikrotikDevice;
use App\Services\AiTroubleshootingService;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    protected $aiService;

    public function __construct(AiTroubleshootingService $aiService)
    {
        $this->aiService = $aiService;
    }

    public function index()
    {
        $devices = MikrotikDevice::orderBy('name', 'asc')->get();
        return view('ai-assistant.index', compact('devices'));
    }

    public function diagnose(Request $request)
    {
        $validated = $request->validate([
            'device_id'  => ['required', 'exists:mikrotik_devices,id'],
            'user_query' => ['nullable', 'string'],
        ]);

        $device = MikrotikDevice::findOrFail($validated['device_id']);
        $analysis = $this->aiService->analyzeNetworkIssue($device, $validated['user_query'] ?? '');

        return response()->json([
            'success'  => true,
            'analysis' => $analysis,
        ]);
    }
}
