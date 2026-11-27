<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\RfidWifiStorage;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class PengaturanWifiRfid extends Page
{
    protected static ?string $navigationLabel = 'WiFi RFID';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 16;

    protected static ?string $slug = 'pengaturan-wifi-rfid';

    protected static ?string $title = 'Pengaturan WiFi RFID';

    protected string $view = 'filament.pages.pengaturan-wifi-rfid';

    public ?string $editingId = null;

    public string $nama_lokasi = '';

    public string $ssid = '';

    public string $password = '';

    public int $priority = 10;

    public bool $is_active = true;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        $user->loadMissing('divisi');
        $singkatan = strtolower(trim((string) $user->divisi?->singkatan));

        return in_array($singkatan, ['pwti', 'superadmin'], true);
    }

    public function saveWifi(RfidWifiStorage $storage): void
    {
        abort_unless(static::canAccess(), 403);

        $validated = $this->validate([
            'nama_lokasi' => ['required', 'string', 'max:100'],
            'ssid' => ['required', 'string', 'max:32', 'regex:/^[^\r\n\t]+$/'],
            'password' => ['nullable', 'string', 'max:64', 'regex:/^[^\r\n\t]*$/'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'is_active' => ['boolean'],
        ], [
            'ssid.regex' => 'SSID tidak boleh mengandung tab atau baris baru.',
            'password.regex' => 'Password tidak boleh mengandung tab atau baris baru.',
        ]);

        $isUpdate = $this->editingId !== null;
        $storage->save($validated, $this->editingId);

        $this->cancelEdit();

        Notification::make()
            ->title($isUpdate ? 'WiFi RFID diperbarui' : 'WiFi RFID ditambahkan')
            ->success()
            ->send();
    }

    public function editWifi(string $id, RfidWifiStorage $storage): void
    {
        abort_unless(static::canAccess(), 403);

        $item = $storage->find($id);

        if (! $item) {
            Notification::make()
                ->title('Data WiFi tidak ditemukan')
                ->danger()
                ->send();

            return;
        }

        $this->resetValidation();
        $this->editingId = (string) $item['id'];
        $this->nama_lokasi = (string) ($item['nama_lokasi'] ?? '');
        $this->ssid = (string) ($item['ssid'] ?? '');
        $this->password = (string) ($item['password'] ?? '');
        $this->priority = (int) ($item['priority'] ?? 10);
        $this->is_active = (bool) ($item['is_active'] ?? true);
    }

    public function cancelEdit(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->nama_lokasi = '';
        $this->ssid = '';
        $this->password = '';
        $this->priority = 10;
        $this->is_active = true;
    }

    public function toggleWifi(string $id, RfidWifiStorage $storage): void
    {
        abort_unless(static::canAccess(), 403);

        $storage->toggleActive($id);

        Notification::make()
            ->title('Status WiFi diperbarui')
            ->success()
            ->send();
    }

    public function deleteWifi(string $id, RfidWifiStorage $storage): void
    {
        abort_unless(static::canAccess(), 403);

        $storage->delete($id);

        if ($this->editingId === $id) {
            $this->cancelEdit();
        }

        Notification::make()
            ->title('WiFi RFID dihapus')
            ->success()
            ->send();
    }

    public function getViewData(): array
    {
        return [
            'networks' => app(RfidWifiStorage::class)->all(),
        ];
    }
}
