<x-layouts.app title="Laporan Realisasi Anggaran Gaji" :breadcrumbs="[['label' => 'Laporan', 'url' => route('laporan.index')], ['label' => 'Anggaran Gaji']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1A1A1A]">Laporan Realisasi Anggaran Gaji per Unit</h1>
            <p class="text-xs text-gray-500 mt-1">Hanya dapat diakses oleh Pimpinan Universitas dan Admin Payroll (BAK). Belum termasuk PPh 21 &amp; penyesuaian eksternal lainnya.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('laporan.index') }}"
               class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-[#1A1A1A] font-bold px-4 py-2 text-xs">
                &larr; Laporan Kehadiran
            </a>
            <a href="{{ route('laporan.gaji.excel', ['periode_id' => $periodeAktif?->id]) }}"
               class="rounded-xl bg-[#1A1A1A] text-white font-bold px-4 py-2 text-xs">
                Ekspor CSV Anggaran
            </a>
        </div>
    </div>

    <x-card class="mb-5">
        <form method="GET" class="flex flex-col sm:flex-row gap-3 items-end">
            <div class="flex-1 w-full">
                <label class="block text-xs font-semibold mb-1">Pilih Periode Penggajian</label>
                <select name="periode_id" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @foreach($periodes as $pr)
                        <option value="{{ $pr->id }}" @selected($periodeAktif?->id === $pr->id)>
                            {{ $pr->periode_label }} ({{ strtoupper($pr->status) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-5 py-2 text-sm cursor-pointer">Tampilkan</button>
        </form>
    </x-card>

    <x-card title="Ringkasan Realisasi Gaji — {{ $periodeAktif?->periode_label ?? '-' }}">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                        <th class="py-3 px-4">Unit Kerja</th>
                        <th class="py-3 px-4 text-center">Jumlah Penerima</th>
                        <th class="py-3 px-4 text-right">Total Gaji Pokok</th>
                        <th class="py-3 px-4 text-right">Total Realisasi Diterima</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rekapGajiPerUnit as $rg)
                        <tr class="hover:bg-gray-50">
                            <td class="py-2.5 px-4 font-semibold">{{ $rg->unit_snapshot }}</td>
                            <td class="py-2.5 px-4 text-center">{{ $rg->jumlah_pegawai }}</td>
                            <td class="py-2.5 px-4 text-right text-gray-600">Rp {{ number_format($rg->total_gaji_pokok, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-right font-bold text-[#1A1A1A]">Rp {{ number_format($rg->total_anggaran, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-xs text-gray-500">Belum ada data penggajian untuk periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-layouts.app>
