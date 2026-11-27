<?php

namespace App\Filament\Pages;

use App\Models\Kegiatan;
use App\Models\User;
use App\Services\RfidScanService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class AbsenNfc extends Page
{
    protected static ?string $navigationLabel = 'Absen NFC';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedWifi;

    protected static ?int $navigationSort = 15;

    protected static ?string $slug = 'absen-nfc';

    protected static ?string $title = 'Absen NFC';

    protected string $view = 'filament.pages.absen-nfc';

    public string $manualUid = '';

    /** @var array<string, mixed>|null */
    public ?array $lastResult = null;

    /** @var array<int, array<string, mixed>> */
    public array $recentScans = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        $user->loadMissing('divisi');

        return strtolower(trim((string) $user->divisi?->singkatan)) === 'superadmin';
    }

    /**
     * Dipanggil dari Web NFC (JS) atau input manual untuk mencatat absensi via UID kartu.
     *
     * @return array<string, mixed>
     */
    public function processScan(string $uid, RfidScanService $scanService): array
    {
        abort_unless(static::canAccess(), 403);

        // Web NFC mengembalikan serialNumber seperti "3d:5d:5a:c3" -> ubah ke "3D5D5AC3".
        $cleanUid = strtoupper((string) preg_replace('/[^a-fA-F0-9]/', '', $uid));

        if ($cleanUid === '') {
            $entry = [
                'success' => false,
                'status' => 'invalid',
                'message' => 'UID kartu kosong atau tidak valid.',
                'uid' => '-',
                'nama' => '-',
                'nim' => '-',
                'divisi' => '-',
                'kegiatan' => null,
                'jam_masuk' => null,
                'jam_keluar' => null,
                'scanned_at' => Carbon::now()->format('H:i:s'),
            ];

            $this->lastResult = $entry;
            $this->dispatch('nfc-scan-error', entry: $entry);

            return $entry;
        }

        $result = $scanService->scan($cleanUid);
        $payload = $result['payload'];

        $now = Carbon::now();
        $entry = [
            'success' => (bool) ($payload['success'] ?? false),
            'status' => (string) ($payload['status'] ?? 'error'),
            'message' => (string) ($payload['message'] ?? 'Terjadi kesalahan'),
            'uid' => (string) ($payload['uid'] ?? $cleanUid),
            'nama' => (string) ($payload['nama'] ?? 'Tidak Dikenal'),
            'nim' => (string) ($payload['nim'] ?? '-'),
            'divisi' => (string) ($payload['divisi'] ?? '-'),
            'kegiatan' => $payload['kegiatan'] ?? null,
            'jam_masuk' => $payload['jam_masuk'] ?? null,
            'jam_keluar' => $payload['jam_keluar'] ?? null,
            'scanned_at' => $now->format('H:i:s'),
            'scanned_date' => $now->translatedFormat('d M Y') . ' • ' . $now->format('H.i') . ' WIB',
        ];

        $this->lastResult = $entry;
        array_unshift($this->recentScans, $entry);
        $this->recentScans = array_slice($this->recentScans, 0, 10);

        if ($entry['success']) {
            $this->dispatch('nfc-scan-success', entry: $entry);
        } else {
            $this->dispatch('nfc-scan-error', entry: $entry);
        }

        return $entry;
    }

    public function submitManualUid(RfidScanService $scanService): void
    {
        $uid = $this->manualUid;
        $this->manualUid = '';
        $this->processScan($uid, $scanService);
    }

    public function getViewData(): array
    {
        $activeKegiatan = Kegiatan::whereDate('tanggal', Carbon::now()->toDateString())
            ->where('is_absen_active', true)
            ->first();

        return [
            'activeKegiatan' => $activeKegiatan,
        ];
    }
}
