<?php

namespace App\Http\Controllers;

use App\Models\AutoDiscovery;
use App\Services\AutoDiscoveryService;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    protected $discoveryService;

    public function __construct(AutoDiscoveryService $discoveryService)
    {
        $this->discoveryService = $discoveryService;
    }

    public function index()
    {
        $discoveries = AutoDiscovery::with('runner')->orderBy('created_at', 'desc')->paginate(10);
        return view('discovery.index', compact('discoveries'));
    }

    public function scan(Request $request)
    {
        $validated = $request->validate([
            'ip_range' => ['required', 'string'],
        ]);

        $res = $this->discoveryService->discoverIpRange($validated['ip_range']);

        return redirect()->route('discovery.index')->with('success', "Scanning selesai. Ditemukan {$res['discovered_count']} perangkat MikroTik.");
    }
}
