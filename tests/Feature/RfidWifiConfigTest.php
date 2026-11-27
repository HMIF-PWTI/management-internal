<?php

namespace Tests\Feature;

use App\Filament\Pages\PengaturanWifiRfid;
use App\Models\Divisi;
use App\Models\User;
use App\Services\RfidWifiStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RfidWifiConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_wifi_config_endpoint_requires_valid_api_key(): void
    {
        Storage::fake('local');
        config(['services.rfid.api_key' => 'test-rfid-key']);

        $this->getJson('/api/rfid/wifi-config')
            ->assertStatus(401);

        $this->withHeader('X-API-KEY', 'wrong-key')
            ->getJson('/api/rfid/wifi-config')
            ->assertStatus(401);
    }

    public function test_wifi_config_returns_active_ordered_decrypted_networks_from_encrypted_storage(): void
    {
        Storage::fake('local');
        config(['services.rfid.api_key' => 'test-rfid-key']);

        $storage = app(RfidWifiStorage::class);

        $storage->save([
            'nama_lokasi' => 'WiFi Nonaktif',
            'ssid' => 'HMIF-Disabled',
            'password' => 'disabled123',
            'priority' => 1,
            'is_active' => false,
        ]);

        $storage->save([
            'nama_lokasi' => 'Hotspot Cadangan',
            'ssid' => 'Hotspot-Terbuka',
            'password' => null,
            'priority' => 20,
            'is_active' => true,
        ]);

        $storage->save([
            'nama_lokasi' => 'WiFi Sekre',
            'ssid' => 'HMIF-Sekre',
            'password' => 'rahasia123',
            'priority' => 5,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 14; $i++) {
            $storage->save([
                'nama_lokasi' => "Lokasi {$i}",
                'ssid' => "WiFi-Extra-{$i}",
                'password' => "pass-{$i}",
                'priority' => 30 + $i,
                'is_active' => true,
            ]);
        }

        // File di storage tersimpan terenkripsi (plaintext tidak terbaca langsung).
        $rawEncrypted = (string) Storage::disk('local')->get(RfidWifiStorage::FILE_PATH);
        $this->assertNotSame('', $rawEncrypted);
        $this->assertStringNotContainsString('rahasia123', $rawEncrypted);

        // Default JSON: hanya 15 item aktif, urut priority ASC.
        $this->withHeader('X-API-KEY', 'test-rfid-key')
            ->getJson('/api/rfid/wifi-config')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 15)
            ->assertJsonCount(15, 'networks')
            ->assertJsonPath('networks.0.ssid', 'HMIF-Sekre')
            ->assertJsonPath('networks.0.password', 'rahasia123')
            ->assertJsonPath('networks.1.ssid', 'Hotspot-Terbuka')
            ->assertJsonPath('networks.1.password', '');

        // Plain format untuk ESP8266.
        $plainResponse = $this->withHeader('X-API-KEY', 'test-rfid-key')
            ->get('/api/rfid/wifi-config?format=plain');

        $plainResponse->assertOk();
        $lines = explode("\n", (string) $plainResponse->getContent());

        $this->assertSame('HMIF_WIFI_V1', $lines[0]);
        $this->assertSame("HMIF-Sekre\trahasia123", $lines[1]);
        $this->assertSame("Hotspot-Terbuka\t", $lines[2]);
        $this->assertCount(16, $lines); // 1 header + 15 SSID
        $this->assertStringNotContainsString('HMIF-Disabled', (string) $plainResponse->getContent());
        $this->assertStringNotContainsString('WiFi-Extra-14', (string) $plainResponse->getContent());
    }

    public function test_non_superadmin_non_pwti_cannot_access_pengaturan_wifi_rfid(): void
    {
        Storage::fake('local');

        $paoDivisi = Divisi::query()->create(['nama' => 'PAO', 'singkatan' => 'PAO']);
        $paoUser = User::query()->create([
            'nama' => 'User PAO',
            'email' => 'pao-wifi@example.com',
            'nim' => '10122021',
            'password' => 'password',
            'id_divisi' => $paoDivisi->id,
            'status_keanggotaan' => 'aktif',
        ]);

        $this->actingAs($paoUser)
            ->get('/admin/pengaturan-wifi-rfid')
            ->assertForbidden();
    }

    public function test_pwti_can_access_and_save_wifi_and_reject_duplicate_ssid(): void
    {
        Storage::fake('local');

        $pwtiDivisi = Divisi::query()->create(['nama' => 'PWTI', 'singkatan' => 'PWTI']);
        $pwtiUser = User::query()->create([
            'nama' => 'User PWTI',
            'email' => 'pwti-wifi@example.com',
            'nim' => '10122022',
            'password' => 'password',
            'id_divisi' => $pwtiDivisi->id,
            'status_keanggotaan' => 'aktif',
        ]);

        $this->actingAs($pwtiUser)
            ->get('/admin/pengaturan-wifi-rfid')
            ->assertOk()
            ->assertSee('Pengaturan WiFi RFID');

        Livewire::actingAs($pwtiUser)
            ->test(PengaturanWifiRfid::class)
            ->set('nama_lokasi', 'Sekre HMIF')
            ->set('ssid', 'HMIF-2.4G')
            ->set('password', 'hmifjaya2026')
            ->set('priority', 5)
            ->set('is_active', true)
            ->call('saveWifi')
            ->assertHasNoErrors()
            ->set('nama_lokasi', 'Duplikat')
            ->set('ssid', 'HMIF-2.4G')
            ->set('password', 'lainnya')
            ->call('saveWifi')
            ->assertHasErrors(['ssid']);

        $items = app(RfidWifiStorage::class)->all();
        $this->assertCount(1, $items);
        $this->assertSame('HMIF-2.4G', $items[0]['ssid']);
        $this->assertSame('hmifjaya2026', $items[0]['password']);

        $rawEncrypted = (string) Storage::disk('local')->get(RfidWifiStorage::FILE_PATH);
        $this->assertStringNotContainsString('hmifjaya2026', $rawEncrypted);
    }

    public function test_superadmin_can_edit_toggle_and_delete_wifi(): void
    {
        Storage::fake('local');

        $superadminDivisi = Divisi::query()->create(['nama' => 'Super Admin', 'singkatan' => 'superadmin']);
        $admin = User::query()->create([
            'nama' => 'Admin WiFi',
            'email' => 'admin-wifi@example.com',
            'nim' => '10122098',
            'password' => 'password',
            'id_divisi' => $superadminDivisi->id,
            'status_keanggotaan' => 'aktif',
        ]);

        $storage = app(RfidWifiStorage::class);
        $created = $storage->save([
            'nama_lokasi' => 'Sekre Lama',
            'ssid' => 'HMIF-Old',
            'password' => 'passlama',
            'priority' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/pengaturan-wifi-rfid')
            ->assertOk()
            ->assertSee('HMIF-Old')
            ->assertDontSee('passlama');

        Livewire::actingAs($admin)
            ->test(PengaturanWifiRfid::class)
            ->call('editWifi', $created['id'])
            ->set('nama_lokasi', 'Sekre Baru')
            ->set('priority', 2)
            ->call('saveWifi')
            ->assertHasNoErrors()
            ->call('toggleWifi', $created['id']);

        $updated = $storage->find($created['id']);
        $this->assertSame('Sekre Baru', $updated['nama_lokasi']);
        $this->assertSame(2, $updated['priority']);
        $this->assertFalse($updated['is_active']);

        Livewire::actingAs($admin)
            ->test(PengaturanWifiRfid::class)
            ->call('deleteWifi', $created['id']);

        $this->assertSame([], $storage->all());
    }
}
