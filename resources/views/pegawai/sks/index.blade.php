<x-layouts.app title="Beban Mengajar Dosen (SKS)" :breadcrumbs="[['label' => 'Beban Mengajar SKS']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1F082E]">Beban Mengajar Dosen (SKS)</h1>
        <p class="text-xs text-gray-500 mt-1">Input mata kuliah yang diampu sebagai dasar perhitungan honor mengajar SKS setelah diverifikasi atasan.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-stat-card label="SKS Terverifikasi (Disetujui)" :value="$totalSksDisetujui . ' SKS'" sub="Masuk perhitungan honor SKS" :accent="true" />
        <x-stat-card label="Menunggu Verifikasi" :value="$totalSksMenunggu . ' SKS'" sub="Dalam tinjauan Kaprodi/Dekan" />
        <x-stat-card label="Periode Tampilan" :value="strtoupper($semester) . ' ' . $tahunAkademik" sub="Filter semester aktif/arsip" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-1">
            <x-card title="Pilih Mata Kuliah Diampu"
                    x-data="{
                        selectedId: @js((string) old('mata_kuliah_id', '')),
                        catalog: @js($masterMataKuliah->mapWithKeys(fn ($m) => [(string) $m->id => ['kode' => $m->kode_mk, 'nama' => $m->nama_mk, 'sks' => $m->sks, 'unit' => $m->unitKerja?->nama ?? '-']]))
                    }">
                @if($masterMataKuliah->isEmpty())
                    <x-empty-state title="Daftar Mata Kuliah Kosong" description="Belum ada mata kuliah aktif yang didaftarkan oleh Kaprodi/Dekan pada prodi Anda." />
                @else
                    <form action="{{ route('sks.store') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Semester *</label>
                                <select name="semester" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                                    <option value="gasal" @selected($semester === 'gasal')>Gasal</option>
                                    <option value="genap" @selected($semester === 'genap')>Genap</option>
                                    <option value="pendek" @selected($semester === 'pendek')>Pendek</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Tahun Akademik *</label>
                                <input type="text" name="tahun_akademik" value="{{ old('tahun_akademik', $tahunAkademik !== 'semua' ? $tahunAkademik : '2026/2027') }}" required
                                       class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1">Mata Kuliah (Kurikulum Prodi/Fakultas) *</label>
                            <select name="mata_kuliah_id" x-model="selectedId" required
                                    class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                                <option value="">-- Pilih Mata Kuliah --</option>
                                @foreach($masterMataKuliah as $mk)
                                    <option value="{{ $mk->id }}">
                                        {{ $mk->kode_mk }} — {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)
                                    </option>
                                @endforeach
                            </select>
                            @error('mata_kuliah_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <template x-if="selectedId && catalog[selectedId]">
                            <div class="rounded-xl border border-[#E2CCF0] bg-[#FAF7FC] p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-bold text-[#43125F]" x-text="catalog[selectedId].kode"></span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#43125F] text-white font-bold" x-text="catalog[selectedId].sks + ' SKS'"></span>
                                </div>
                                <div class="font-semibold text-[#1F082E]" x-text="catalog[selectedId].nama"></div>
                                <div class="text-[11px] text-gray-500" x-text="'Unit: ' + catalog[selectedId].unit"></div>
                            </div>
                        </template>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Kelas *</label>
                                <input type="text" name="kelas" value="{{ old('kelas', 'A') }}" required placeholder="Contoh: A, B, 01"
                                       class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm uppercase focus:border-[#43125F] focus:outline-none">
                                @error('kelas') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', date('Y-m-d')) }}"
                                       class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1">Skema Pengampuan</label>
                            <select name="skema_pengampuan" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                                <option value="penuh" @selected(old('skema_pengampuan', 'penuh') === 'penuh')>Penuh 1 Semester</option>
                                <option value="paruh_1" @selected(old('skema_pengampuan') === 'paruh_1')>Paruh 1 (Pra-UTS / Bergantian)</option>
                                <option value="paruh_2" @selected(old('skema_pengampuan') === 'paruh_2')>Paruh 2 (Pasca-UTS / Pengganti)</option>
                                <option value="team_teaching" @selected(old('skema_pengampuan') === 'team_teaching')>Team Teaching</option>
                            </select>
                            <p class="text-[11px] text-gray-500 mt-1">Pilih paruh semester atau team teaching jika kelas diampu bergantian oleh 2 dosen.</p>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold py-2.5 text-sm cursor-pointer">
                            Ajukan Beban Mengajar
                        </button>
                    </form>
                @endif
            </x-card>
        </div>

        <div class="lg:col-span-2 space-y-5">
            <x-card title="Daftar Beban Mengajar Saya">
                <x-slot:actions>
                    <form method="GET" class="flex items-center gap-2 text-xs">
                        <select name="semester" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                            <option value="gasal" @selected($semester === 'gasal')>Gasal</option>
                            <option value="genap" @selected($semester === 'genap')>Genap</option>
                            <option value="pendek" @selected($semester === 'pendek')>Pendek</option>
                            <option value="semua" @selected($semester === 'semua')>Semua Semester</option>
                        </select>
                        <select name="tahun_akademik" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                            <option value="2026/2027" @selected($tahunAkademik === '2026/2027')>2026/2027</option>
                            <option value="2025/2026" @selected($tahunAkademik === '2025/2026')>2025/2026</option>
                            <option value="semua" @selected($tahunAkademik === 'semua')>Semua T.A.</option>
                        </select>
                    </form>
                </x-slot:actions>

                @if($bebans->isEmpty())
                    <x-empty-state title="Belum Ada Data SKS" description="Belum ada mata kuliah yang diinput untuk periode ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                                    <th class="py-3 px-4">Mata Kuliah</th>
                                    <th class="py-3 px-4">SKS / Skema</th>
                                    <th class="py-3 px-4">Status &amp; Log Tanggal</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($bebans as $b)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-[#1F082E]">{{ $b->nama_mk }}</div>
                                            <div class="font-mono text-xs text-gray-500">{{ $b->kode_mk }} &middot; <span class="font-sans capitalize">{{ $b->semester }} {{ $b->tahun_akademik }}</span></div>
                                        </td>
                                        <td class="py-3 px-4 text-xs">
                                            <div><strong>{{ $b->sks }} SKS</strong> &middot; Kelas {{ $b->kelas }}</div>
                                            <div class="text-[11px] text-purple-800 mt-0.5">{{ $b->skema_label }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-xs space-y-1">
                                            <div class="flex flex-wrap items-center gap-1">
                                                <x-badge :type="$b->status_verifikasi">{{ ucfirst($b->status_verifikasi) }}</x-badge>
                                                @if($b->tanggal_selesai)
                                                    <x-badge type="warning">Selesai / Dialihkan</x-badge>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-gray-500 space-y-0.5">
                                                <div>Diajukan: {{ $b->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                                @if($b->diverifikasi_pada)
                                                    <div>{{ $b->status_verifikasi === 'disetujui' ? 'Disetujui' : 'Ditolak' }}: {{ $b->diverifikasi_pada->format('d/m/Y H:i') }} ({{ $b->verifikator?->name ?? 'Atasan' }})</div>
                                                @endif
                                                @if($b->tanggal_selesai)
                                                    <div class="text-amber-800 font-medium">Selesai/Dialihkan: {{ $b->tanggal_selesai->format('d/m/Y') }} &mdash; {{ $b->catatan_penghentian }}</div>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            @if($b->status_verifikasi !== 'disetujui')
                                                <form action="{{ route('sks.destroy', $b->id) }}" method="POST"
                                                      onsubmit="const alasan = prompt('Batalkan pengajuan {{ $b->kode_mk }}? (Catatan singkat opsional, terekam di log):', 'Salah pilih kelas/mata kuliah'); if (alasan === null) return false; this.querySelector('input[name=alasan_hapus]').value = alasan; return true;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="alasan_hapus" value="">
                                                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold cursor-pointer">Hapus</button>
                                                </form>
                                            @else
                                                <span class="text-[11px] text-gray-400">Terkunci</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            @if(isset($riwayatDihapus) && $riwayatDihapus->isNotEmpty())
                <x-card title="Riwayat Pembatalan / Penghapusan SKS ({{ $riwayatDihapus->count() }})" subtitle="Data yang dibatalkan sebelum verifikasi tetap tersimpan sebagai jejak audit.">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#FAF7FC]">
                                    <th class="py-2.5 px-3">Mata Kuliah</th>
                                    <th class="py-2.5 px-3">SKS / Kelas</th>
                                    <th class="py-2.5 px-3">Log Tanggal</th>
                                    <th class="py-2.5 px-3">Alasan Hapus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($riwayatDihapus as $del)
                                    <tr class="text-gray-600">
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-[#1F082E]">{{ $del->nama_mk }}</div>
                                            <div class="font-mono text-[11px] text-gray-500">{{ $del->kode_mk }}</div>
                                        </td>
                                        <td class="py-2.5 px-3">{{ $del->sks }} SKS &middot; Kelas {{ $del->kelas }}</td>
                                        <td class="py-2.5 px-3 space-y-0.5">
                                            <div>Diajukan: {{ $del->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                            <div class="text-rose-700 font-medium">Dihapus: {{ $del->deleted_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                        </td>
                                        <td class="py-2.5 px-3">{{ $del->alasan_hapus ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.app>
