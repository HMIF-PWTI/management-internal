<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RfidWifiStorage
{
    public const FILE_PATH = 'rfid/wifi-networks.enc';

    /**
     * Ambil seluruh daftar WiFi dari file terenkripsi, terurut priority ASC.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::FILE_PATH)) {
            return [];
        }

        $encrypted = $disk->get(self::FILE_PATH);

        if (! is_string($encrypted) || trim($encrypted) === '') {
            return [];
        }

        try {
            $decrypted = Crypt::decryptString($encrypted);
            $decoded = json_decode($decrypted, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            Log::warning('Gagal membaca file konfigurasi WiFi RFID terenkripsi', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        if (! is_array($decoded)) {
            return [];
        }

        usort($decoded, function (array $a, array $b): int {
            $priorityCmp = ((int) ($a['priority'] ?? 10)) <=> ((int) ($b['priority'] ?? 10));

            if ($priorityCmp !== 0) {
                return $priorityCmp;
            }

            $createdCmp = strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? ''));

            if ($createdCmp !== 0) {
                return $createdCmp;
            }

            return strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        return array_values($decoded);
    }

    /**
     * Ambil maksimal N jaringan WiFi yang berstatus aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public function active(int $limit = 15): array
    {
        $active = array_filter(
            $this->all(),
            fn (array $item): bool => (bool) ($item['is_active'] ?? false),
        );

        return array_slice(array_values($active), 0, $limit);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        foreach ($this->all() as $item) {
            if (($item['id'] ?? null) === $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Tambah atau perbarui satu entri WiFi ke storage terenkripsi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function save(array $data, ?string $id = null): array
    {
        $namaLokasi = trim((string) ($data['nama_lokasi'] ?? ''));
        $ssid = trim((string) ($data['ssid'] ?? ''));
        $password = filled($data['password'] ?? null) ? (string) $data['password'] : null;
        $priority = (int) ($data['priority'] ?? 10);
        $isActive = (bool) ($data['is_active'] ?? true);

        $items = $this->all();

        foreach ($items as $existing) {
            if (($existing['id'] ?? null) !== $id && ($existing['ssid'] ?? '') === $ssid) {
                throw ValidationException::withMessages([
                    'ssid' => 'SSID tersebut sudah terdaftar.',
                ]);
            }
        }

        $now = now()->toIso8601String();
        $savedItem = null;

        if ($id !== null) {
            foreach ($items as $index => $existing) {
                if (($existing['id'] ?? null) === $id) {
                    $savedItem = [
                        'id' => $id,
                        'nama_lokasi' => $namaLokasi,
                        'ssid' => $ssid,
                        'password' => $password,
                        'priority' => $priority,
                        'is_active' => $isActive,
                        'created_at' => (string) ($existing['created_at'] ?? $now),
                        'updated_at' => $now,
                    ];
                    $items[$index] = $savedItem;
                    break;
                }
            }
        }

        if ($savedItem === null) {
            $savedItem = [
                'id' => $id ?? (string) Str::ulid(),
                'nama_lokasi' => $namaLokasi,
                'ssid' => $ssid,
                'password' => $password,
                'priority' => $priority,
                'is_active' => $isActive,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $items[] = $savedItem;
        }

        $this->writeAll($items);

        return $savedItem;
    }

    public function toggleActive(string $id): void
    {
        $items = $this->all();
        $changed = false;
        $now = now()->toIso8601String();

        foreach ($items as $index => $item) {
            if (($item['id'] ?? null) === $id) {
                $items[$index]['is_active'] = ! (bool) ($item['is_active'] ?? false);
                $items[$index]['updated_at'] = $now;
                $changed = true;
                break;
            }
        }

        if ($changed) {
            $this->writeAll($items);
        }
    }

    public function delete(string $id): void
    {
        $items = array_values(array_filter(
            $this->all(),
            fn (array $item): bool => ($item['id'] ?? null) !== $id,
        ));

        $this->writeAll($items);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function writeAll(array $items): void
    {
        $encrypted = Crypt::encryptString(json_encode(array_values($items), JSON_THROW_ON_ERROR));

        Storage::disk('local')->put(self::FILE_PATH, $encrypted);
    }
}
