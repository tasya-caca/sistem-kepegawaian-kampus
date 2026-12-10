<x-layouts.app title="Proses Penggajian Bulanan" :breadcrumbs="[['label' => 'Admin Payroll (BAK)'], ['label' => 'Proses Penggajian']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Proses Penggajian Bulanan</h1>
        <p class="text-xs text-gray-500 mt-1">Pilih periode untuk menghitung gaji seluruh pegawai secara otomatis, tinjau rincian, kunci, lalu rilis slip gaji.</p>
    </div>

    <!-- Form Hitung Periode Baru & Pilih Periode -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <x-card title="Hitung / Buat Draft Periode">
            <form action="{{ route('payroll.proses.generate') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Bulan</label>
                        <select name="bulan" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected($m == now()->month)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tahun</label>
                        <input type="number" name="tahun" value="{{ now()->year }}" min="2020" max="{{ now()->year }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold py-2.5 text-sm cursor-pointer">
                    Hitung Penggajian Periode Ini
                </button>
            </form>
        </x-card>

        <div class="lg:col-span-2">
            <x-card title="Riwayat Periode Penggajian">
                <div class="flex flex-wrap gap-2">
                    @forelse($periodes as $pr)
                        <a href="{{ route('payroll.proses.index', ['periode_id' => $pr->id]) }}"
                           class="rounded-xl border px-3.5 py-2 text-xs font-semibold flex items-center gap-2 {{ $penggajianAktif?->id === $pr->id ? 'bg-[#1A1A1A] text-white border-[#1A1A1A]' : 'bg-[#F5F6F8] text-[#1A1A1A] border-gray-200 hover:bg-amber-50' }}">
                            <span>{{ $pr->periode_label }}</span>
                            <x-badge :type="$pr->status">{{ strtoupper($pr->status) }}</x-badge>
                        </a>
                    @empty
                        <p class="text-xs text-gray-500">Belum ada periode penggajian diproses.</p>
                    @endforelse
                </div>

                @if($penggajianAktif)
                    @php
                        $skippedList = $penggajianAktif->skipped_pegawai_json ?? [];
                        $hasSkipped = count($skippedList) > 0;
                    @endphp

                    <div class="mt-4 pt-4 border-t border-gray-100 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs space-y-1">
                                <div>
                                    Periode Aktif: <strong class="text-sm text-[#1A1A1A]">{{ $penggajianAktif->periode_label }}</strong>
                                    @if($penggajianAktif->konfirmasi_parsial)
                                        <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Parsial Terkonfirmasi</span>
                                    @endif
                                </div>
                                <div class="text-gray-600">
                                    Jumlah Penerima: <strong>{{ $penggajianAktif->total_pegawai }} pegawai</strong> &middot;
                                    Total Anggaran: <strong class="text-[#1A1A1A]">Rp {{ number_format($penggajianAktif->total_anggaran, 0, ',', '.') }}</strong>
                                </div>
                                @if($penggajianAktif->alasan_buka_kunci && $penggajianAktif->status === 'draft')
                                    <div class="text-amber-700">
                                        Terakhir dibuka kembali dari Locked: <em>"{{ $penggajianAktif->alasan_buka_kunci }}"</em>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-2 items-center">
                                <a href="{{ route('payroll.proses.export', $penggajianAktif->id) }}"
                                   class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-[#1A1A1A] font-bold px-4 py-2 text-xs">
                                    Ekspor Rekap (Excel/CSV)
                                </a>

                                @if($penggajianAktif->status === 'locked')
                                    <form action="{{ route('payroll.proses.release', $penggajianAktif->id) }}" method="POST" onsubmit="return confirm('Rilis resmi seluruh slip gaji ke portal pegawai? Setelah dirilis periode tidak dapat dibuka kembali.')">
                                        @csrf
                                        <button type="submit" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 text-xs cursor-pointer">
                                            Rilis Slip Gaji
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($penggajianAktif->status === 'draft')
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4" x-data="{ confirmPartial: false }">
                                <form action="{{ route('payroll.proses.lock', $penggajianAktif->id) }}" method="POST"
                                      onsubmit="return confirm('Kunci penggajian periode {{ $penggajianAktif->periode_label }}? Setelah dikunci, data tidak dapat diubah kecuali dibuka kunci oleh Admin Payroll.')"
                                      class="space-y-3">
                                    @csrf
                                    @if($hasSkipped)
                                        <label class="flex items-start gap-2.5 text-xs text-rose-900 font-medium cursor-pointer">
                                            <input type="checkbox" name="konfirmasi_parsial" value="1" x-model="confirmPartial"
                                                   class="mt-0.5 rounded border-rose-400 text-rose-600 focus:ring-rose-500">
                                            <span>Saya mengerti <strong>{{ count($skippedList) }} pegawai</strong> dengan komponen gaji belum lengkap tersebut tidak akan menerima slip pada periode ini.</span>
                                        </label>
                                    @endif

                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs text-amber-900">
                                            @if($hasSkipped)
                                                Lengkapi komponen gaji yang kurang lalu hitung ulang, atau centang konfirmasi di atas untuk mengunci secara parsial.
                                            @else
                                                Pastikan seluruh rincian slip sudah benar sebelum mengunci dan merilis.
                                            @endif
                                        </span>
                                        <button type="submit"
                                                @if($hasSkipped) :disabled="!confirmPartial" :class="!confirmPartial ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-amber-500 hover:bg-amber-600 cursor-pointer'" @else class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold px-4 py-2 text-xs cursor-pointer" @endif
                                                class="rounded-xl text-white font-bold px-4 py-2 text-xs">
                                            Kunci Data
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @elseif($penggajianAktif->status === 'locked')
                            <div class="rounded-xl border border-gray-200 bg-[#F5F6F8] p-4" x-data="{ openUnlock: false }">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs text-gray-600">Periode dalam status <strong>Terkunci (Locked)</strong>. Perlu koreksi data sebelum rilis?</span>
                                    <button type="button" @click="openUnlock = !openUnlock"
                                            class="rounded-xl border border-amber-400 bg-amber-50 hover:bg-amber-100 text-amber-900 font-bold px-3.5 py-1.5 text-xs cursor-pointer">
                                        Buka Kunci (Kembali ke Draft)
                                    </button>
                                </div>

                                <form x-show="openUnlock" x-cloak action="{{ route('payroll.proses.unlock', $penggajianAktif->id) }}" method="POST" class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                                    @csrf
                                    <label class="block text-xs font-semibold text-[#1A1A1A]">Alasan Buka Kunci (Wajib dicatat ke Audit Log)</label>
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <input type="text" name="alasan" required minlength="5" maxlength="500"
                                               placeholder="Contoh: Koreksi presensi dan komponen tunjangan jabatan..."
                                               class="flex-1 rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs focus:border-[#FFD500] focus:outline-none">
                                        <button type="submit" class="rounded-xl bg-[#1A1A1A] hover:bg-black text-[#FFD500] font-bold px-4 py-2 text-xs cursor-pointer">
                                            Konfirmasi Buka Kunci
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    @if($penggajianAktif && !empty($penggajianAktif->skipped_pegawai_json))
        <div class="mb-6 rounded-2xl border-2 border-rose-300 bg-rose-50 p-5 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-rose-600 text-white font-bold flex items-center justify-center shrink-0 text-sm">!</div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-sm font-bold text-rose-900">
                        Peringatan: {{ count($penggajianAktif->skipped_pegawai_json) }} Pegawai Dilewati Karena Komponen Gaji Belum Lengkap
                    </h2>
                    <p class="text-xs text-rose-800 mt-1">
                        Slip gaji pegawai berikut tidak dibuat dan tombol <strong>Kunci Data</strong> ditahan hingga komponen dilengkapi di Master Komponen Gaji atau dikonfirmasi secara eksplisit.
                    </p>
                    <div class="mt-3 overflow-x-auto bg-white rounded-xl border border-rose-200">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-rose-100/70 text-rose-900 uppercase">
                                <tr>
                                    <th class="py-2 px-3">Pegawai</th>
                                    <th class="py-2 px-3">Unit Kerja</th>
                                    <th class="py-2 px-3">Komponen Wajib yang Kurang</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-rose-100">
                                @foreach($penggajianAktif->skipped_pegawai_json as $sk)
                                    <tr>
                                        <td class="py-2 px-3">
                                            <div class="font-semibold text-[#1A1A1A]">{{ $sk['nama'] ?? '-' }}</div>
                                            <div class="font-mono text-[11px] text-gray-500">{{ $sk['nip'] ?? '-' }}</div>
                                        </td>
                                        <td class="py-2 px-3 text-gray-600">{{ $sk['unit'] ?? '-' }}</td>
                                        <td class="py-2 px-3 text-rose-700 font-medium">
                                            {{ implode(', ', $sk['komponen_kurang'] ?? []) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($penggajianAktif)
        <x-card title="Rincian Slip Gaji — {{ $penggajianAktif->periode_label }}">
            <x-slot:actions>
                <form method="GET" class="flex gap-2">
                    <input type="hidden" name="periode_id" value="{{ $penggajianAktif->id }}">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIP / Nama / Unit..." class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="rounded-lg bg-[#1A1A1A] text-white px-3 py-1.5 text-xs font-semibold cursor-pointer">Cari</button>
                </form>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Pegawai & Unit</th>
                            <th class="py-3 px-4">Hadir / SKS</th>
                            <th class="py-3 px-4">Pokok & Tunj.</th>
                            <th class="py-3 px-4">Presensi & SKS</th>
                            <th class="py-3 px-4">Potongan</th>
                            <th class="py-3 px-4">Total Diterima</th>
                            <th class="py-3 px-4 text-right">PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($slips as $s)
                            <tr class="hover:bg-gray-50 text-xs">
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-[#1A1A1A]">{{ $s->nama_snapshot }}</div>
                                    <div class="text-gray-500">{{ $s->nip_snapshot }} &middot; {{ $s->unit_snapshot }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div>{{ $s->hari_hadir }} hari hadir</div>
                                    @if($s->tipe_pegawai_snapshot === 'dosen')
                                        <div class="text-gray-500">{{ $s->total_sks }} SKS</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4">Rp {{ number_format($s->gaji_pokok + $s->tunjangan_jabatan + $s->tunjangan_lain, 0, ',', '.') }}</td>
                                <td class="py-3 px-4">Rp {{ number_format($s->tunjangan_presensi + $s->honor_sks, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-rose-600">
                                    - Rp {{ number_format($s->total_potongan, 0, ',', '.') }}
                                    @if($s->potongan_melebihi_pendapatan)
                                        <div class="mt-0.5 inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-semibold">
                                            Potongan &gt; Pendapatan
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-bold text-[#1A1A1A]">Rp {{ number_format($s->total_diterima, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('payroll.slip.pdf', $s->id) }}" class="px-2.5 py-1 rounded-lg bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-xs text-gray-500">Belum ada slip gaji yang terbuat pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $slips->links() }}</div>
        </x-card>
    @endif
</x-layouts.app>
