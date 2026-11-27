<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RfidScanService;
use Illuminate\Http\Request;

class RfidScanController extends Controller
{
    public function scan(Request $request, RfidScanService $scanService)
    {
        $request->validate([
            'uid' => 'required|string',
        ]);

        $result = $scanService->scan($request->uid);

        return response()->json($result['payload'], $result['http_status']);
    }
}
