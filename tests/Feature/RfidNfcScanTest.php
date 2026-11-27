<?php

namespace Tests\Feature;

use App\Filament\Pages\AbsenNfc;
use App\Models\Absensi;
use App\Models\CekKartu;
use App\Models\Divisi;
use App\Models\RfidCard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class RfidNfcScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_rfid_scan_records_checkin_checkout_and_rejects_unknown_or_inactive(): void
    {
        Mail::fake();
        config(['services.rfid.api_key' => 'test-rfid-key']);

        $divisi = Divisi::query()->create(['nama' => 'PWTI', 'singkatan' => 'PWTI']);
        $user = User::query()->create([
            'nama' => 'Anggota Uji',
            'email' => 'anggota@example.com',
            'nim' => '10122001',
            'password' => 'password',
            'id_divisi' => $divisi->id,
            'status_keanggotaan' => 'aktif',
        ]);

        RfidCard::query()->create([
            'uid' => '3D5D5AC3',
            'nim' => $user->nim,
            'nama' => $user->nama,
            'divisi_id' => $divisi->id,
            'is_active' => true,
        ]);

        RfidCard::query()->create([
            'uid' => 'DEADBEEF',
            'nim' => '10122002',
            'nama' => 'Kartu Nonaktif',
            'divisi_id' => $divisi->id,
            'is_active' => false,
        ]);

        // Kartu tidak terdaftar -> 404
        $this->withHeader('X-API-KEY', 'test-rfid-key')
            ->postJson('/api/rfid/scan', ['uid' => '00000000'])
            ->assertStatus(404)
            ->assertJsonPath('status', 'unknown');

        // Kartu nonaktif -> 403
        $this->withHeader('X-API-KEY', 'test-rfid-key')
            ->postJson('/api/rfid/scan', ['uid' => 'DEADBEEF'])
            ->assertStatus(403)
            ->assertJsonPath('status', 'inactive');

        // Scan pertama -> masuk
        $this->withHeader('X-API-KEY', 'test-rfid-key')
            ->postJson('/api/rfid/scan', ['uid' => '3d5d5ac3'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'hadir');

        // Scan kedua -> pulang
        $this->withHeader('X-API-KEY', 'test-rfid-key')
            ->postJson('/api/rfid/scan', ['uid' => '3D5D5AC3'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'pulang');

        $this->assertSame(1, Absensi::count());
        $this->assertSame(4, CekKartu::count());
    }

    public function test_non_superadmin_cannot_access_absen_nfc_or_lkmm(): void
    {
        $divisi = Divisi::query()->create(['nama' => 'Pengembangan Aparatur Organisasi', 'singkatan' => 'PAO']);
        $member = User::query()->create([
            'nama' => 'Member PAO',
            'email' => 'pao@example.com',
            'nim' => '10122010',
            'password' => 'password',
            'id_divisi' => $divisi->id,
            'status_keanggotaan' => 'aktif',
        ]);

        $this->actingAs($member)
            ->get('/admin/absen-nfc')
            ->assertForbidden();

        $this->actingAs($member)
            ->get('/admin/lkmm-pendaftarans')
            ->assertForbidden();
    }

    public function test_superadmin_can_scan_web_nfc_colon_uid_on_absen_nfc_page(): void
    {
        Mail::fake();

        $superadminDivisi = Divisi::query()->create(['nama' => 'Super Admin', 'singkatan' => 'superadmin']);
        $admin = User::query()->create([
            'nama' => 'Admin NFC',
            'email' => 'admin@example.com',
            'nim' => '10122099',
            'password' => 'password',
            'id_divisi' => $superadminDivisi->id,
            'status_keanggotaan' => 'aktif',
        ]);

        RfidCard::query()->create([
            'uid' => '3D5D5AC3',
            'nim' => $admin->nim,
            'nama' => $admin->nama,
            'divisi_id' => $superadminDivisi->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/absen-nfc')
            ->assertOk()
            ->assertSee('Scanner NFC HP')
            ->assertSee('hmifNfcSettingsModal');

        $this->actingAs($admin)
            ->get('/admin/lkmm-pendaftarans')
            ->assertOk();

        Livewire::actingAs($admin)
            ->test(AbsenNfc::class)
            ->call('processScan', '3d:5d:5a:c3')
            ->assertSet('lastResult.success', true)
            ->assertSet('lastResult.status', 'hadir')
            ->assertSet('lastResult.uid', '3D5D5AC3')
            ->assertDispatched('nfc-scan-success')
            ->assertNotDispatched('nfc-scan-error')
            ->set('manualUid', '3D5D5AC3')
            ->call('submitManualUid')
            ->assertSet('lastResult.success', true)
            ->assertSet('lastResult.status', 'pulang')
            ->assertDispatched('nfc-scan-success')
            ->assertNotDispatched('nfc-scan-error')
            ->call('processScan', '00000000')
            ->assertSet('lastResult.success', false)
            ->assertDispatched('nfc-scan-error')
            ->assertNotDispatched('nfc-scan-success')
            ->call('processScan', '   ')
            ->assertSet('lastResult.success', false)
            ->assertDispatched('nfc-scan-error')
            ->assertNotDispatched('nfc-scan-success');

        $this->assertDatabaseHas('absensis', [
            'user_id' => $admin->id,
            'status' => 'pulang',
        ]);
    }
}
