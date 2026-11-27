<x-filament-panels::page>
    <style>
        .wifi-banner { padding: .9rem 1.05rem; border-radius: .85rem; background: rgb(254 243 199 / .65); border: 1px solid rgb(251 191 36 / .45); margin-bottom: 1.25rem; }
        .dark .wifi-banner { background: rgb(245 158 11 / .12); border-color: rgb(245 158 11 / .3); }
        .wifi-grid { display: grid; grid-template-columns: minmax(0, 390px) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
        .wifi-card { border: 1px solid rgb(226 232 240); border-radius: 1rem; background: #fff; padding: 1.25rem; box-shadow: 0 1px 3px rgb(15 23 42 / .06); }
        .dark .wifi-card { border-color: rgb(255 255 255 / .1); background: rgb(24 24 27); }
        .wifi-title { font-size: 1rem; font-weight: 700; color: rgb(15 23 42); }
        .dark .wifi-title { color: #fff; }
        .wifi-muted { font-size: .82rem; color: rgb(100 116 139); line-height: 1.45; }
        .dark .wifi-muted { color: rgb(161 161 170); }
        .wifi-field { margin-top: .95rem; }
        .wifi-label { display: block; font-size: .82rem; font-weight: 700; color: rgb(30 41 59); margin-bottom: .35rem; }
        .dark .wifi-label { color: rgb(228 228 231); }
        .wifi-input { width: 100%; border: 1px solid rgb(203 213 225); border-radius: .6rem; padding: .55rem .8rem; font-size: .9rem; background: #fff; color: rgb(15 23 42); box-sizing: border-box; }
        .dark .wifi-input { border-color: rgb(63 63 70); background: rgb(39 39 42); color: #fff; }
        .wifi-pw-wrap { position: relative; display: flex; gap: .45rem; }
        .wifi-pw-wrap .wifi-input { flex: 1; min-width: 0; }
        .wifi-err { margin-top: .3rem; font-size: .78rem; color: rgb(220 38 38); font-weight: 600; }
        .dark .wifi-err { color: rgb(248 113 113); }
        .wifi-check { display: flex; align-items: center; gap: .55rem; margin-top: 1rem; font-size: .88rem; font-weight: 600; color: rgb(30 41 59); cursor: pointer; }
        .dark .wifi-check { color: rgb(228 228 231); }
        .wifi-actions { display: flex; gap: .55rem; margin-top: 1.15rem; flex-wrap: wrap; }
        .wifi-btn { display: inline-flex; align-items: center; justify-content: center; border-radius: .6rem; padding: .6rem 1rem; font-size: .85rem; font-weight: 700; cursor: pointer; border: none; transition: opacity .15s; }
        .wifi-btn:disabled { opacity: .55; cursor: not-allowed; }
        .wifi-btn-primary { background: rgb(217 119 6); color: #fff; }
        .wifi-btn-secondary { background: rgb(226 232 240); color: rgb(15 23 42); }
        .dark .wifi-btn-secondary { background: rgb(39 39 42); color: #fff; }
        .wifi-btn-danger { background: rgb(254 226 226); color: rgb(185 28 28); }
        .dark .wifi-btn-danger { background: rgb(239 68 68 / .18); color: rgb(252 165 165); }
        .wifi-btn-sm { padding: .38rem .7rem; font-size: .78rem; border-radius: .5rem; }
        .wifi-list { margin-top: .9rem; display: flex; flex-direction: column; gap: .7rem; }
        .wifi-item { display: flex; align-items: center; justify-content: space-between; gap: .85rem; flex-wrap: wrap; padding: .85rem .95rem; border: 1px solid rgb(226 232 240); border-radius: .8rem; background: rgb(248 250 252); }
        .dark .wifi-item { border-color: rgb(255 255 255 / .08); background: rgb(39 39 42 / .55); }
        .wifi-badge { display: inline-block; border-radius: 999px; padding: .18rem .6rem; font-size: .72rem; font-weight: 800; }
        .wifi-badge-on { background: rgb(209 250 229); color: rgb(6 95 70); }
        .wifi-badge-off { background: rgb(226 232 240); color: rgb(71 85 105); }
        .dark .wifi-badge-on { background: rgb(16 185 129 / .2); color: rgb(110 231 183); }
        .dark .wifi-badge-off { background: rgb(63 63 70); color: rgb(212 212 216); }
        .wifi-item-meta { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; margin-top: .25rem; font-size: .8rem; color: rgb(100 116 139); }
        .dark .wifi-item-meta { color: rgb(161 161 170); }
        .wifi-item-actions { display: flex; gap: .4rem; flex-wrap: wrap; }
        @media (max-width: 960px) { .wifi-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="wifi-banner">
        <div class="wifi-title">Sinkronisasi WiFi Alat RFID (Tanpa Ubah Database)</div>
        <p class="wifi-muted" style="margin-top:.2rem;">
            Daftar WiFi disimpan terenkripsi di file storage server (<code>storage/app/private</code>) tanpa menyentuh database.
            Maksimal <strong>15 WiFi aktif</strong> (urut prioritas terkecil) akan otomatis ditarik oleh ESP8266 melalui <code>/api/rfid/wifi-config</code>.
        </p>
    </div>

    <div class="wifi-grid">
        {{-- Form Tambah / Edit WiFi --}}
        <form class="wifi-card" wire:submit="saveWifi">
            <div class="wifi-title">
                {{ $editingId ? 'Edit WiFi RFID' : 'Tambah WiFi RFID' }}
            </div>
            <p class="wifi-muted" style="margin-top:.2rem;">
                Pastikan SSID dan password sesuai jaringan WiFi <strong>2.4 GHz</strong> yang dipakai alat.
            </p>

            <div class="wifi-field">
                <label class="wifi-label" for="wifi-nama-lokasi">Nama Lokasi / Label</label>
                <input
                    id="wifi-nama-lokasi"
                    type="text"
                    class="wifi-input"
                    wire:model="nama_lokasi"
                    placeholder="Contoh: WiFi Sekre / Hotspot HP Ketua"
                    maxlength="100"
                    required
                />
                @error('nama_lokasi')
                    <div class="wifi-err">{{ $message }}</div>
                @enderror
            </div>

            <div class="wifi-field">
                <label class="wifi-label" for="wifi-ssid">SSID (Nama WiFi)</label>
                <input
                    id="wifi-ssid"
                    type="text"
                    class="wifi-input"
                    wire:model="ssid"
                    placeholder="Contoh: HMIF-Sekre"
                    maxlength="32"
                    required
                />
                <div class="wifi-muted" style="margin-top:.2rem;">Harus persis sama (huruf besar/kecil) dengan nama WiFi.</div>
                @error('ssid')
                    <div class="wifi-err">{{ $message }}</div>
                @enderror
            </div>

            <div class="wifi-field" x-data="{ showPassword: false }">
                <label class="wifi-label" for="wifi-password">Password WiFi</label>
                <div class="wifi-pw-wrap">
                    <input
                        id="wifi-password"
                        :type="showPassword ? 'text' : 'password'"
                        class="wifi-input"
                        wire:model="password"
                        placeholder="Kosongkan jika tanpa password"
                        maxlength="64"
                        autocomplete="new-password"
                    />
                    <button
                        type="button"
                        class="wifi-btn wifi-btn-secondary wifi-btn-sm"
                        @click="showPassword = !showPassword"
                        x-text="showPassword ? 'Sembunyi' : 'Lihat'"
                    ></button>
                </div>
                <div class="wifi-muted" style="margin-top:.2rem;">Disimpan terenkripsi. Kosongkan jika WiFi terbuka.</div>
                @error('password')
                    <div class="wifi-err">{{ $message }}</div>
                @enderror
            </div>

            <div class="wifi-field">
                <label class="wifi-label" for="wifi-priority">Prioritas</label>
                <input
                    id="wifi-priority"
                    type="number"
                    class="wifi-input"
                    wire:model="priority"
                    min="1"
                    max="999"
                    required
                />
                <div class="wifi-muted" style="margin-top:.2rem;">Angka lebih kecil diprioritaskan (default: 10).</div>
                @error('priority')
                    <div class="wifi-err">{{ $message }}</div>
                @enderror
            </div>

            <label class="wifi-check">
                <input type="checkbox" wire:model="is_active" />
                <span>Aktif (disinkronkan ke ESP8266)</span>
            </label>

            <div class="wifi-actions">
                <button type="submit" class="wifi-btn wifi-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveWifi">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan WiFi' }}
                    </span>
                    <span wire:loading wire:target="saveWifi">Menyimpan...</span>
                </button>

                @if ($editingId)
                    <button type="button" class="wifi-btn wifi-btn-secondary" wire:click="cancelEdit">
                        Batal
                    </button>
                @endif
            </div>
        </form>

        {{-- Daftar WiFi Tersimpan --}}
        <div class="wifi-card">
            <div class="wifi-title">Daftar WiFi Terdaftar ({{ count($networks) }})</div>
            <p class="wifi-muted" style="margin-top:.2rem;">
                Password tidak ditampilkan di daftar demi keamanan; klik <strong>Edit</strong> bila perlu melihat/mengubah.
            </p>

            @if (count($networks) === 0)
                <div class="wifi-item" style="margin-top:.9rem; justify-content:center; text-align:center; padding:1.75rem 1rem;">
                    <span class="wifi-muted">Belum ada WiFi RFID terdaftar. Tambahkan lewat form di sebelah kiri.</span>
                </div>
            @else
                <div class="wifi-list">
                    @foreach ($networks as $net)
                        <div class="wifi-item" wire:key="wifi-{{ $net['id'] }}">
                            <div style="min-width:0;">
                                <div style="display:flex; align-items:center; gap:.5rem; flex-wrap:wrap;">
                                    <span class="wifi-title" style="font-size:.95rem;">{{ $net['nama_lokasi'] }}</span>
                                    @if ($net['is_active'])
                                        <span class="wifi-badge wifi-badge-on">AKTIF</span>
                                    @else
                                        <span class="wifi-badge wifi-badge-off">NONAKTIF</span>
                                    @endif
                                </div>

                                <div class="wifi-item-meta">
                                    <span>SSID: <code>{{ $net['ssid'] }}</code></span>
                                    <span>&bull;</span>
                                    <span>Prioritas: <strong>{{ $net['priority'] }}</strong></span>
                                    <span>&bull;</span>
                                    <span>{{ filled($net['password'] ?? null) ? 'Password tersimpan' : 'Tanpa password' }}</span>
                                </div>
                            </div>

                            <div class="wifi-item-actions">
                                <button
                                    type="button"
                                    class="wifi-btn wifi-btn-secondary wifi-btn-sm"
                                    wire:click="toggleWifi('{{ $net['id'] }}')"
                                >
                                    {{ $net['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                                <button
                                    type="button"
                                    class="wifi-btn wifi-btn-secondary wifi-btn-sm"
                                    wire:click="editWifi('{{ $net['id'] }}')"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    class="wifi-btn wifi-btn-danger wifi-btn-sm"
                                    wire:click="deleteWifi('{{ $net['id'] }}')"
                                    wire:confirm="Hapus WiFi {{ $net['ssid'] }} dari daftar?"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
