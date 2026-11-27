<x-filament-panels::page>
    <style>
        .nfc-grid { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 1.25rem; }
        .nfc-card { border: 1px solid rgb(226 232 240); border-radius: 1rem; background: #fff; padding: 1.25rem; box-shadow: 0 1px 3px rgb(15 23 42 / .06); }
        .dark .nfc-card { border-color: rgb(255 255 255 / .1); background: rgb(24 24 27); }
        .nfc-title { font-size: 1rem; font-weight: 700; color: rgb(15 23 42); }
        .dark .nfc-title { color: #fff; }
        .nfc-muted { font-size: .84rem; color: rgb(100 116 139); }
        .dark .nfc-muted { color: rgb(161 161 170); }
        .nfc-banner { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; padding: .85rem 1rem; border-radius: .75rem; background: rgb(254 243 199 / .65); border: 1px solid rgb(251 191 36 / .45); margin-bottom: 1.25rem; }
        .dark .nfc-banner { background: rgb(245 158 11 / .12); border-color: rgb(245 158 11 / .3); }
        .nfc-scan-box { margin-top: 1rem; border: 2px dashed rgb(203 213 225); border-radius: 1rem; padding: 1.75rem 1.25rem; text-align: center; transition: border-color .2s, background-color .2s; }
        .dark .nfc-scan-box { border-color: rgb(63 63 70); }
        .nfc-scan-box.active { border-color: rgb(16 185 129); background: rgb(16 185 129 / .07); }
        .nfc-pulse { width: 4rem; height: 4rem; margin: 0 auto .85rem; border-radius: 999px; display: flex; align-items: center; justify-content: center; background: rgb(241 245 249); color: rgb(71 85 105); font-weight: 800; font-size: .9rem; }
        .dark .nfc-pulse { background: rgb(39 39 42); color: rgb(212 212 216); }
        .nfc-scan-box.active .nfc-pulse { background: rgb(16 185 129); color: #fff; animation: nfcPulse 1.6s ease-in-out infinite; }
        @keyframes nfcPulse { 0%,100% { box-shadow: 0 0 0 0 rgb(16 185 129 / .45); } 50% { box-shadow: 0 0 0 14px rgb(16 185 129 / 0); } }
        .nfc-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border-radius: .65rem; padding: .7rem 1.25rem; font-size: .9rem; font-weight: 700; cursor: pointer; border: none; transition: opacity .15s; }
        .nfc-btn:disabled { opacity: .5; cursor: not-allowed; }
        .nfc-btn-primary { background: rgb(217 119 6); color: #fff; }
        .nfc-btn-danger { background: rgb(220 38 38); color: #fff; }
        .nfc-btn-secondary { background: rgb(226 232 240); color: rgb(15 23 42); }
        .dark .nfc-btn-secondary { background: rgb(39 39 42); color: #fff; }
        .nfc-alert { margin-top: .85rem; border-radius: .65rem; padding: .75rem .9rem; font-size: .84rem; line-height: 1.45; }
        .nfc-alert-warn { background: rgb(254 243 199); color: rgb(146 64 14); border: 1px solid rgb(251 191 36 / .6); }
        .dark .nfc-alert-warn { background: rgb(245 158 11 / .15); color: rgb(253 224 71); }
        .nfc-alert-err { background: rgb(254 226 226); color: rgb(153 27 27); border: 1px solid rgb(248 113 113 / .5); }
        .dark .nfc-alert-err { background: rgb(239 68 68 / .15); color: rgb(252 165 165); }
        .nfc-manual { margin-top: 1.15rem; padding-top: 1rem; border-top: 1px solid rgb(226 232 240); }
        .dark .nfc-manual { border-top-color: rgb(255 255 255 / .1); }
        .nfc-input-row { display: flex; gap: .5rem; margin-top: .5rem; }
        .nfc-input { flex: 1; min-width: 0; border: 1px solid rgb(203 213 225); border-radius: .6rem; padding: .55rem .8rem; font-size: .9rem; font-family: ui-monospace, SFMono-Regular, monospace; text-transform: uppercase; background: #fff; color: rgb(15 23 42); }
        .dark .nfc-input { border-color: rgb(63 63 70); background: rgb(39 39 42); color: #fff; }
        .nfc-badge { display: inline-block; border-radius: 999px; padding: .2rem .7rem; font-size: .75rem; font-weight: 800; letter-spacing: .03em; }
        .nfc-badge-hadir { background: rgb(209 250 229); color: rgb(6 95 70); }
        .nfc-badge-pulang { background: rgb(219 234 254); color: rgb(30 64 175); }
        .nfc-badge-err { background: rgb(254 226 226); color: rgb(153 27 27); }
        .dark .nfc-badge-hadir { background: rgb(16 185 129 / .2); color: rgb(110 231 183); }
        .dark .nfc-badge-pulang { background: rgb(59 130 246 / .2); color: rgb(147 197 253); }
        .dark .nfc-badge-err { background: rgb(239 68 68 / .2); color: rgb(252 165 165); }
        .nfc-result-box { margin-top: .9rem; border-radius: .85rem; padding: 1rem; border: 1px solid rgb(226 232 240); background: rgb(248 250 252); }
        .dark .nfc-result-box { border-color: rgb(255 255 255 / .1); background: rgb(39 39 42 / .55); }
        .nfc-kv { display: grid; grid-template-columns: 95px minmax(0, 1fr); gap: .35rem .5rem; margin-top: .75rem; font-size: .86rem; }
        .nfc-kv dt { color: rgb(100 116 139); }
        .dark .nfc-kv dt { color: rgb(161 161 170); }
        .nfc-kv dd { font-weight: 600; color: rgb(15 23 42); margin: 0; word-break: break-word; }
        .dark .nfc-kv dd { color: #fff; }
        .nfc-history { margin-top: 1.25rem; }
        .nfc-history-list { margin-top: .75rem; display: flex; flex-direction: column; gap: .5rem; }
        .nfc-history-item { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .65rem .85rem; border-radius: .65rem; border: 1px solid rgb(226 232 240); font-size: .85rem; }
        .dark .nfc-history-item { border-color: rgb(255 255 255 / .08); }
        @media (max-width: 900px) { .nfc-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="nfc-banner">
        <div>
            <div class="nfc-title">
                Kegiatan Aktif Hari Ini:
                <span>{{ $activeKegiatan?->nama ?? 'Absensi Harian (Tidak ada kegiatan aktif)' }}</span>
            </div>
            <div class="nfc-muted">
                Tanggal: {{ now()->translatedFormat('d F Y') }} &bull; Menggunakan database &amp; aturan absensi yang sama dengan alat ESP8266.
            </div>
        </div>
    </div>

    <div class="nfc-grid">
        {{-- Panel Kiri: Kontrol Scanner NFC + Input Manual --}}
        <div class="nfc-card">
            <div class="nfc-title">Scanner NFC HP (Web NFC)</div>
            <p class="nfc-muted" style="margin-top:.25rem;">
                Tempelkan kartu RFID/NFC anggota ke bagian belakang HP Android (Chrome, HTTPS).
            </p>

            <div
                wire:ignore
                x-data="window.hmifNfcScanner($wire)"
                x-init="init()"
            >
                <div class="nfc-scan-box" :class="{ 'active': scanning }">
                    <div class="nfc-pulse" x-text="busy ? '...' : (scanning ? 'TAP' : 'NFC')"></div>

                    <div class="nfc-title" x-text="statusTitle"></div>
                    <p class="nfc-muted" style="margin:.35rem 0 1rem;" x-text="statusDesc"></p>

                    <div style="display:flex; justify-content:center; gap:.5rem; flex-wrap:wrap;">
                        <button
                            type="button"
                            class="nfc-btn nfc-btn-primary"
                            x-show="!scanning"
                            :disabled="!supported || busy"
                            @click="startScan()"
                        >
                            Mulai Scan NFC
                        </button>

                        <button
                            type="button"
                            class="nfc-btn nfc-btn-danger"
                            x-show="scanning"
                            @click="stopScan()"
                        >
                            Hentikan Scan
                        </button>
                    </div>
                </div>

                <template x-if="noticeMessage">
                    <div
                        class="nfc-alert"
                        :class="noticeType === 'error' ? 'nfc-alert-err' : 'nfc-alert-warn'"
                        x-text="noticeMessage"
                    ></div>
                </template>
            </div>

            {{-- Fallback input UID manual / USB RFID keyboard reader --}}
            <form class="nfc-manual" wire:submit="submitManualUid">
                <label class="nfc-title" for="manual-uid-input" style="font-size:.88rem;">
                    Input UID Manual / Tes
                </label>
                <p class="nfc-muted" style="margin-top:.15rem;">
                    Bisa dipakai untuk tes di laptop atau reader USB RFID (format: <code>3D5D5AC3</code> atau <code>3d:5d:5a:c3</code>).
                </p>
                <div class="nfc-input-row">
                    <input
                        id="manual-uid-input"
                        type="text"
                        class="nfc-input"
                        wire:model="manualUid"
                        placeholder="Contoh: 3D5D5AC3"
                        autocomplete="off"
                    />
                    <button type="submit" class="nfc-btn nfc-btn-secondary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="submitManualUid">Kirim</span>
                        <span wire:loading wire:target="submitManualUid">...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Panel Kanan: Hasil Scan Terakhir --}}
        <div class="nfc-card">
            <div class="nfc-title">Hasil Scan Terakhir</div>

            @if ($lastResult)
                @php
                    $badgeClass = match ($lastResult['status']) {
                        'hadir' => 'nfc-badge-hadir',
                        'pulang' => 'nfc-badge-pulang',
                        default => 'nfc-badge-err',
                    };
                    $badgeLabel = match ($lastResult['status']) {
                        'hadir' => 'MASUK',
                        'pulang' => 'PULANG',
                        'inactive' => 'NONAKTIF',
                        'unknown' => 'TIDAK TERDAFTAR',
                        default => 'DITOLAK',
                    };
                @endphp

                <div class="nfc-result-box">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem;">
                        <span class="nfc-badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        <span class="nfc-muted">{{ $lastResult['scanned_at'] }}</span>
                    </div>

                    <div class="nfc-title" style="margin-top:.65rem; font-size:1.1rem;">
                        {{ $lastResult['nama'] }}
                    </div>
                    <div class="nfc-muted">{{ $lastResult['message'] }}</div>

                    <dl class="nfc-kv">
                        <dt>UID</dt>
                        <dd><code>{{ $lastResult['uid'] }}</code></dd>

                        <dt>NIM</dt>
                        <dd>{{ $lastResult['nim'] }}</dd>

                        <dt>Divisi</dt>
                        <dd>{{ $lastResult['divisi'] }}</dd>

                        @if ($lastResult['jam_masuk'])
                            <dt>Jam Masuk</dt>
                            <dd>{{ $lastResult['jam_masuk'] }}</dd>
                        @endif

                        @if ($lastResult['jam_keluar'])
                            <dt>Jam Pulang</dt>
                            <dd>{{ $lastResult['jam_keluar'] }}</dd>
                        @endif
                    </dl>
                </div>
            @else
                <div class="nfc-result-box" style="text-align:center; padding:2rem 1rem;">
                    <div class="nfc-muted">Belum ada kartu yang di-scan pada sesi ini.</div>
                </div>
            @endif
        </div>
    </div>

    {{-- Riwayat Scan Sesi Ini --}}
    @if (count($recentScans) > 0)
        <div class="nfc-card nfc-history">
            <div class="nfc-title">Riwayat Scan Sesi Ini ({{ count($recentScans) }} terakhir)</div>
            <div class="nfc-history-list">
                @foreach ($recentScans as $scan)
                    @php
                        $itemBadge = match ($scan['status']) {
                            'hadir' => ['nfc-badge-hadir', 'MASUK'],
                            'pulang' => ['nfc-badge-pulang', 'PULANG'],
                            'inactive' => ['nfc-badge-err', 'NONAKTIF'],
                            default => ['nfc-badge-err', 'DITOLAK'],
                        };
                    @endphp
                    <div class="nfc-history-item">
                        <div>
                            <strong>{{ $scan['nama'] }}</strong>
                            <span class="nfc-muted"> &bull; <code>{{ $scan['uid'] }}</code> &bull; {{ $scan['message'] }}</span>
                        </div>
                        <div style="display:flex; align-items:center; gap:.6rem; flex-shrink:0;">
                            <span class="nfc-badge {{ $itemBadge[0] }}">{{ $itemBadge[1] }}</span>
                            <span class="nfc-muted">{{ $scan['scanned_at'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <script>
        window.hmifNfcScanner = function ($wire) {
            return {
                supported: false,
                scanning: false,
                busy: false,
                statusTitle: 'Memeriksa dukungan NFC...',
                statusDesc: '',
                noticeType: 'warn',
                noticeMessage: '',
                abortController: null,
                lastUid: null,
                lastTapAt: 0,
                audioCtx: null,

                init() {
                    if (!window.isSecureContext) {
                        this.supported = false;
                        this.statusTitle = 'Butuh Koneksi HTTPS';
                        this.statusDesc = 'Browser memblokir Web NFC pada koneksi HTTP biasa.';
                        this.noticeType = 'warn';
                        this.noticeMessage = 'Buka halaman ini lewat HTTPS (atau domain production / ngrok HTTPS) menggunakan Chrome di HP Android. Untuk tes lokal sementara, pakai Input UID Manual di bawah.';
                        return;
                    }

                    if (!('NDEFReader' in window)) {
                        this.supported = false;
                        this.statusTitle = 'Web NFC Tidak Didukung';
                        this.statusDesc = 'Browser atau perangkat ini tidak mendukung Web NFC API.';
                        this.noticeType = 'warn';
                        this.noticeMessage = 'Web NFC hanya tersedia di Chrome/Chromium pada HP Android. Untuk perangkat lain, gunakan alat ESP8266 atau Input UID Manual di bawah.';
                        return;
                    }

                    this.supported = true;
                    this.statusTitle = 'Siap Memindai';
                    this.statusDesc = 'Tekan "Mulai Scan NFC" lalu tempelkan kartu ke belakang HP.';
                },

                beep(ok) {
                    try {
                        this.audioCtx = this.audioCtx || new (window.AudioContext || window.webkitAudioContext)();
                        const playTone = (freq, startOffset, duration) => {
                            const osc = this.audioCtx.createOscillator();
                            const gain = this.audioCtx.createGain();
                            osc.type = 'sine';
                            osc.frequency.value = freq;
                            gain.gain.value = 0.12;
                            osc.connect(gain);
                            gain.connect(this.audioCtx.destination);
                            osc.start(this.audioCtx.currentTime + startOffset);
                            osc.stop(this.audioCtx.currentTime + startOffset + duration);
                        };

                        if (ok) {
                            playTone(920, 0, 0.12);
                            navigator.vibrate?.(80);
                        } else {
                            playTone(340, 0, 0.11);
                            playTone(280, 0.16, 0.14);
                            navigator.vibrate?.([70, 60, 70]);
                        }
                    } catch (_) {
                        // Abaikan jika audio diblokir oleh kebijakan autoplay browser.
                    }
                },

                async startScan() {
                    if (!this.supported || this.scanning) return;

                    this.noticeMessage = '';
                    this.abortController = new AbortController();

                    try {
                        const reader = new NDEFReader();
                        await reader.scan({ signal: this.abortController.signal });

                        this.scanning = true;
                        this.statusTitle = 'Menunggu Kartu...';
                        this.statusDesc = 'Tempelkan kartu RFID/NFC ke sensor NFC HP Anda.';

                        reader.addEventListener('readingerror', () => {
                            this.beep(false);
                            this.noticeType = 'error';
                            this.noticeMessage = 'Kartu terdeteksi, tetapi gagal dibaca oleh Web NFC. Kemungkinan kartu MIFARE Classic belum berformat NDEF atau chip NFC HP tidak mendukung MIFARE Classic.';
                        });

                        reader.addEventListener('reading', async ({ serialNumber }) => {
                            const uid = (serialNumber || '').replace(/[^a-fA-F0-9]/g, '').toUpperCase();
                            const now = Date.now();

                            if (!uid) {
                                this.beep(false);
                                this.noticeType = 'error';
                                this.noticeMessage = 'Kartu terbaca tetapi UID (serialNumber) kosong.';
                                return;
                            }

                            // Cegah double-tap tak sengaja yang langsung mengubah MASUK -> PULANG.
                            if (this.busy || (uid === this.lastUid && now - this.lastTapAt < 2500)) {
                                return;
                            }

                            this.busy = true;
                            this.lastUid = uid;
                            this.lastTapAt = now;
                            this.noticeMessage = '';
                            this.statusTitle = 'Memproses UID ' + uid + '...';

                            try {
                                const res = await $wire.processScan(uid);
                                this.beep(Boolean(res && res.success));
                            } catch (err) {
                                this.beep(false);
                                this.noticeType = 'error';
                                this.noticeMessage = 'Gagal mengirim data absensi ke server. Periksa koneksi internet.';
                            } finally {
                                this.busy = false;
                                if (this.scanning) {
                                    this.statusTitle = 'Menunggu Kartu...';
                                }
                            }
                        });
                    } catch (err) {
                        this.scanning = false;
                        this.noticeType = 'error';
                        if (err && err.name === 'NotAllowedError') {
                            this.noticeMessage = 'Izin NFC ditolak. Aktifkan NFC di HP dan izinkan akses NFC di browser.';
                        } else {
                            this.noticeMessage = 'Gagal memulai scanner NFC: ' + (err?.message || err);
                        }
                    }
                },

                stopScan() {
                    if (this.abortController) {
                        this.abortController.abort();
                        this.abortController = null;
                    }
                    this.scanning = false;
                    this.statusTitle = 'Scan Dihentikan';
                    this.statusDesc = 'Tekan "Mulai Scan NFC" untuk memindai lagi.';
                },

                destroy() {
                    this.stopScan();
                },
            };
        }
    </script>
</x-filament-panels::page>
