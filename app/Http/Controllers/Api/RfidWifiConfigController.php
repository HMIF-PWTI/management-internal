<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RfidWifiStorage;
use Illuminate\Http\Request;

class RfidWifiConfigController extends Controller
{
    public function index(Request $request, RfidWifiStorage $wifiStorage)
    {
        $networks = $wifiStorage->active(15);

        if ($request->query('format') === 'plain') {
            $lines = ['HMIF_WIFI_V1'];

            foreach ($networks as $network) {
                $ssid = $this->stripControlChars((string) ($network['ssid'] ?? ''));

                if ($ssid === '') {
                    continue;
                }

                $password = $this->stripControlChars((string) ($network['password'] ?? ''));
                $lines[] = "{$ssid}\t{$password}";
            }

            return response(implode("\n", $lines), 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        return response()->json([
            'success' => true,
            'count' => count($networks),
            'networks' => array_map(fn (array $network) => [
                'nama_lokasi' => (string) ($network['nama_lokasi'] ?? ''),
                'ssid' => (string) ($network['ssid'] ?? ''),
                'password' => (string) ($network['password'] ?? ''),
                'priority' => (int) ($network['priority'] ?? 10),
            ], $networks),
        ]);
    }

    private function stripControlChars(string $value): string
    {
        return str_replace(["\r", "\n", "\t"], '', $value);
    }
}
