<?php

namespace App\Services;

use App\Mail\AbsensiNotificationMail;
use App\Models\Absensi;
use App\Models\CekKartu;
use App\Models\Kegiatan;
use App\Models\RfidCard;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RfidScanService
{
    /**
     * Proses scan UID kartu RFID/NFC dan kembalikan HTTP status + payload JSON.
     *
     * @return array{http_status: int, payload: array<string, mixed>}
     */
    public function scan(string $rawUid): array
    {
        $uid = strtoupper(trim($rawUid));
        $now = Carbon::now();

        $rfidCard = RfidCard::where('uid', $uid)->first();

        if (! $rfidCard) {
            CekKartu::create([
                'uid' => $uid,
                'rfid_card_id' => null,
                'user_id' => null,
                'status' => 'unknown',
                'scanned_at' => $now,
            ]);

            return [
                'http_status' => 404,
                'payload' => [
                    'success' => false,
                    'message' => 'Kartu tidak terdaftar',
                    'status' => 'unknown',
                    'uid' => $uid,
                ],
            ];
        }

        // Relasi RfidCard::user() menghubungkan kartu dan user melalui NIM.
        $user = $rfidCard->user()
            ->with('divisi')
            ->first();

        $cekKartu = CekKartu::create([
            'uid' => $uid,
            'rfid_card_id' => $rfidCard->id,
            'user_id' => $user?->id,
            'status' => ! $rfidCard->is_active ? 'inactive' : 'valid',
            'scanned_at' => $now,
        ]);

        if (! $rfidCard->is_active) {
            return [
                'http_status' => 403,
                'payload' => [
                    'success' => false,
                    'message' => 'Kartu tidak aktif',
                    'status' => 'inactive',
                    'uid' => $uid,
                    'nim' => $rfidCard->nim,
                    'nama' => $rfidCard->nama,
                    'divisi' => $rfidCard->divisi?->singkatan ?? $rfidCard->divisi?->nama ?? $rfidCard->jabatan ?? '-',
                ],
            ];
        }

        $kegiatan = Kegiatan::whereDate('tanggal', $now->toDateString())
            ->where('is_absen_active', true)
            ->first();

        $absensi = Absensi::where('rfid_card_id', $rfidCard->id)
            ->whereDate('tanggal', $now->toDateString())
            ->where('kegiatan_id', $kegiatan?->id)
            ->first();

        if (! $absensi) {
            $absensi = Absensi::create([
                'user_id' => $user?->id,
                'rfid_card_id' => $rfidCard->id,
                'cek_kartu_id' => $cekKartu->id,
                'kegiatan_id' => $kegiatan?->id,
                'tanggal' => $now->toDateString(),
                'jam_masuk' => $now->format('H:i:s'),
                'status' => 'hadir',
            ]);

            $message = 'Absen masuk berhasil';
            $mailSubject = 'Notifikasi Absen Masuk';
        } else {
            $absensi->update([
                'jam_keluar' => $now->format('H:i:s'),
                'status' => 'pulang',
            ]);

            $message = 'Absen pulang berhasil';
            $mailSubject = 'Notifikasi Absen Pulang';
        }

        $absensi->load(['user.divisi', 'kegiatan']);

        $emailSent = false;
        $emailStatus = 'not_sent';

        if (! $user) {
            $emailStatus = 'user_not_found';

            Log::warning('Email absensi tidak dikirim karena user RFID tidak ditemukan', [
                'absensi_id' => $absensi->id,
                'rfid_card_id' => $rfidCard->id,
                'uid' => $uid,
                'nim' => $rfidCard->nim,
            ]);
        } elseif (blank($user->email)) {
            $emailStatus = 'email_empty';

            Log::warning('Email absensi tidak dikirim karena email user kosong', [
                'absensi_id' => $absensi->id,
                'user_id' => $user->id,
            ]);
        } elseif (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            $emailStatus = 'email_invalid';

            Log::warning('Email absensi tidak dikirim karena format email tidak valid', [
                'absensi_id' => $absensi->id,
                'user_id' => $user->id,
            ]);
        } else {
            // Kirim email di background setelah response HTTP selesai dikirim
            app()->terminating(function () use ($user, $absensi, $mailSubject) {
                try {
                    Mail::to($user->email)->send(
                        new AbsensiNotificationMail($absensi, $mailSubject)
                    );
                } catch (Throwable $exception) {
                    Log::error('Email absensi gagal dikirim', [
                        'absensi_id' => $absensi->id,
                        'user_id' => $user->id,
                        'exception' => $exception,
                    ]);
                }
            });

            $emailSent = true;
            $emailStatus = 'sent_after_response';
        }

        return [
            'http_status' => 200,
            'payload' => [
                'success' => true,
                'message' => $message,
                'status' => $absensi->status,
                'uid' => $uid,
                'nim' => $rfidCard->nim ?? $user?->nim,
                'nama' => $rfidCard->nama ?? $user?->nama,
                'email' => $user?->email,
                'email_sent' => $emailSent,
                'email_status' => $emailStatus,
                'divisi' => $user?->divisi?->singkatan ?? $rfidCard->divisi?->singkatan ?? $rfidCard->divisi?->nama ?? $rfidCard->jabatan ?? '-',
                'kegiatan' => $kegiatan?->nama,
                'tanggal' => $absensi->tanggal,
                'jam_masuk' => $absensi->jam_masuk,
                'jam_keluar' => $absensi->jam_keluar,
                'absensi' => $absensi,
            ],
        ];
    }
}
