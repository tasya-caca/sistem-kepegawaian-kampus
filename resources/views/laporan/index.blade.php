<x-layouts.app title="Laporan Terpadu" :breadcrumbs="[['label' => 'Laporan Eksekutif']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1A1A1A]">Laporan Kepegawaian, Kehadiran & Anggaran</h1>
            <p class="text-xs text-gray-500 mt-1">Unduh laporan rekapitulasi resmi dalam format PDF maupun Spreadsheet (Excel CSV).</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('laporan.pdf', ['bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $unitId]) }}"
               class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2 text-xs">
                Ekspor PDF
            </a>
            <a href="{{ route('laporan.excel', ['bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $unitId]) }}"
               class="rounded-xl bg-[#1A1A1A] text-white font-bold px-4 py-2 text-xs">
                Ekspor Excel (.CSV)
            </a>
        </div>
    </div>

    <x-card class="mb-5">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <select name="bulan" class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($bulan == $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <input type="number" name="tahun" value="{{ $tahun }}" class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
            <select name="unit_id" class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua Unit Kerja</option>
                @foreach($units as $u)
                    <option value="{{ $u->id }}" @selected($unitId == $u->id)>{{ $u->nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-[#FFD500] text-[#1A1A1A] font-bold px-4 py-2 text-sm cursor-pointer">Tampilkan</button>
        </form>
    </x-card>

    @if($bolehLihatGaji && $rekapGajiPerUnit->isNotEmpty())
        <x-card title="Ringkasan Realisasi Gaji per Unit Kerja" class="mb-5">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Unit Kerja</th>
                            <th class="py-3 px-4 text-center">Jumlah Pegawai</th>
                            <th class="py-3 px-4 text-right">Total Realisasi Gaji</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($rekapGajiPerUnit as $rg)
                            <tr>
                                <td class="py-2.5 px-4 font-semibold">{{ $rg->unit_snapshot }}</td>
                                <td class="py-2.5 px-4 text-center">{{ $rg->jumlah_pegawai }}</td>
                                <td class="py-2.5 px-4 text-right font-bold">Rp {{ number_format($rg->total_anggaran, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif

    <x-card title="Rekap Daftar Pegawai & Kehadiran ({{ $rekapKehadiran->count() }} Pegawai)">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#F5F6F8]">
                        <th class="py-3 px-4">NIP & Nama</th>
                        <th class="py-3 px-4">Unit Kerja & Jabatan</th>
                        <th class="py-3 px-4 text-center">Hadir</th>
                        <th class="py-3 px-4 text-center">Terlambat</th>
                        <th class="py-3 px-4 text-center">Izin</th>
                        <th class="py-3 px-4 text-center">Sakit</th>
                        <th class="py-3 px-4 text-center">Alpa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($rekapKehadiran as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="py-2.5 px-4">
                                <div class="font-semibold text-[#1A1A1A]">{{ $row['pegawai']->nama_bergelar }}</div>
                                <div class="font-mono text-gray-500">{{ $row['pegawai']->nip }}</div>
                            </td>
                            <td class="py-2.5 px-4">
                                <div>{{ $row['pegawai']->unitKerja?->nama }}</div>
                                <div class="text-gray-500">{{ $row['pegawai']->ringkasan_jabatan }}</div>
                            </td>
                            <td class="py-2.5 px-4 text-center font-bold text-emerald-700">{{ $row['hadir'] }}</td>
                            <td class="py-2.5 px-4 text-center font-bold text-amber-700">{{ $row['terlambat'] }}</td>
                            <td class="py-2.5 px-4 text-center">{{ $row['izin'] }}</td>
                            <td class="py-2.5 px-4 text-center">{{ $row['sakit'] }}</td>
                            <td class="py-2.5 px-4 text-center font-bold text-rose-700">{{ $row['alpa'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</x-layouts.app>
