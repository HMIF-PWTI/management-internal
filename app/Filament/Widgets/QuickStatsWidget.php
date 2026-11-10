<?php

namespace App\Filament\Widgets;

use App\Models\Absensi;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class QuickStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

                // fix bug absen
        $isSuperAdmin = strtolower(trim($user->divisi?->singkatan ?? '')) === 'superadmin';
        $absensiHariIni = Absensi::where(function ($query) use ($user, $isSuperAdmin) {
                // cek apakah user_id cocok?
                $query->where('user_id', $user->id)
                    // jika user_id kosong cari lewat relasi kartu RFID nya
                        ->orWhereHas('rfidCard', function ($rfidQuery) use ($user, $isSuperAdmin) {
                        // cocokan nim dengan nim user
                        $rfidQuery->where('nim', $user->nim);
                        
                        // khusus super admin jika tidak bisa hadir dengan cara akui juga kartu yang berawalan dengan admin
                        if ($isSuperAdmin) {
                            $rfidQuery->orWhere('nim', 'like', 'ADMIN_%');
                        }
                    });
            })
            ->whereDate('tanggal', now()->toDateString())
            ->first();

        return [
            Stat::make('NIM', $user->nim ?? '-'),

            Stat::make('Divisi', $user->divisi?->nama ?? '-'),

            Stat::make('Status Keanggotaan', $user->status_keanggotaan ?? '-'),

            Stat::make('Status Absensi Hari Ini', $absensiHariIni?->status ?? 'Belum Absen'),
        ];
    }
}