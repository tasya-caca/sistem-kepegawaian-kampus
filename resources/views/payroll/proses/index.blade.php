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
                        <input type="number" name="tahun" value="{{ now()->year }}" min="2020" max="2035" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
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
                    <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs space-y-1">
                            <div>Periode Aktif: <strong class="text-sm text-[#1A1A1A]">{{ $penggajianAktif->periode_label }}</strong></div>
                            <div class="text-gray-600">
                                Jumlah Penerima: <strong>{{ $penggajianAktif->total_pegawai }} pegawai</strong> &middot;
                                Total Anggaran: <strong class="text-[#1A1A1A]">Rp {{ number_format($penggajianAktif->total_anggaran, 0, ',', '.') }}</strong>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('payroll.proses.export', $penggajianAktif->id) }}"
                               class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-[#1A1A1A] font-bold px-4 py-2 text-xs">
                                Ekspor Rekap (Excel/CSV)
                            </a>
                            @if($penggajianAktif->status === 'draft')
                                <form action="{{ route('payroll.proses.lock', $penggajianAktif->id) }}" method="POST" onsubmit="return confirm('Kunci penggajian periode {{ $penggajianAktif->periode_label }}? Setelah dikunci nominal tidak dapat diubah.')">
                                    @csrf
                                    <button type="submit" class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold px-4 py-2 text-xs cursor-pointer">
                                        Kunci Data
                                    </button>
                                </form>
                            @endif

                            @if(in_array($penggajianAktif->status, ['draft', 'locked']))
                                <form action="{{ route('payroll.proses.release', $penggajianAktif->id) }}" method="POST" onsubmit="return confirm('Rilis resmi seluruh slip gaji ke portal pegawai?')">
                                    @csrf
                                    <button type="submit" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 text-xs cursor-pointer">
                                        Rilis Slip Gaji
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            </x-card>
        </div>
    </div>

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
                        @foreach($slips as $s)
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
                                <td class="py-3 px-4 text-rose-600">- Rp {{ number_format($s->total_potongan, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 font-bold text-[#1A1A1A]">Rp {{ number_format($s->total_diterima, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('payroll.slip.pdf', $s->id) }}" class="px-2.5 py-1 rounded-lg bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold">PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $slips->links() }}</div>
        </x-card>
    @endif
</x-layouts.app>
