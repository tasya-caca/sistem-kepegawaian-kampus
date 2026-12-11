<x-layouts.app title="Daftar Tim & Rekap Presensi Unit" :breadcrumbs="[['label' => 'Atasan'], ['label' => 'Presensi & Tim Unit']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1F082E]">Anggota Tim & Rekap Presensi Unit</h1>
            <p class="text-xs text-gray-500 mt-1">Pantau kehadiran bulanan anggota tim di unit kerja Anda.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" class="flex items-center gap-2 text-xs">
                <select name="bulan" onchange="this.form.submit()" class="rounded-xl border border-gray-300 bg-white px-3 py-2">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($bulan == $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                    @endfor
                </select>
                <select name="tahun" onchange="this.form.submit()" class="rounded-xl border border-gray-300 bg-white px-3 py-2">
                    @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                    @endfor
                </select>
            </form>

            <a href="{{ route('atasan.tim.export', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
               class="rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-4 py-2 text-xs">
                Ekspor Rekap (CSV)
            </a>
        </div>
    </div>

    <x-card title="Rekap Presensi Anggota Tim ({{ $rekap->count() }} Pegawai)">
        @if($rekap->isEmpty())
            <x-empty-state title="Belum Ada Anggota Tim" description="Belum ada bawahan langsung atau anggota unit terdaftar." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                            <th class="py-3 px-4">Pegawai & Jabatan</th>
                            <th class="py-3 px-4 text-center">Hadir</th>
                            <th class="py-3 px-4 text-center">Terlambat</th>
                            <th class="py-3 px-4 text-center">Izin</th>
                            <th class="py-3 px-4 text-center">Sakit</th>
                            <th class="py-3 px-4 text-center">Alpa</th>
                            <th class="py-3 px-4 text-center">Pulang Cepat</th>
                            <th class="py-3 px-4 text-center">Lembur</th>
                            <th class="py-3 px-4 text-right">Profil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($rekap as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :pegawai="$row['pegawai']" size="sm" />
                                        <div>
                                            <div class="font-semibold text-[#1F082E]">{{ $row['pegawai']->nama_bergelar }}</div>
                                            <div class="text-xs text-gray-500">{{ $row['pegawai']->unitKerja?->nama }} &middot; {{ $row['pegawai']->ringkasan_jabatan }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-emerald-700">{{ $row['hadir'] }}</td>
                                <td class="py-3 px-4 text-center font-bold text-amber-700">{{ $row['terlambat'] }}</td>
                                <td class="py-3 px-4 text-center font-bold text-amber-600">{{ $row['izin'] }}</td>
                                <td class="py-3 px-4 text-center font-bold text-sky-700">{{ $row['sakit'] }}</td>
                                <td class="py-3 px-4 text-center font-bold text-rose-700">{{ $row['alpa'] }}</td>
                                <td class="py-3 px-4 text-center font-bold text-orange-700">{{ $row['pulang_cepat'] }}</td>
                                <td class="py-3 px-4 text-center font-bold text-purple-700">{{ $row['lembur'] }}</td>
                                <td class="py-3 px-4 text-right">
                                    @if(auth()->user()->can('viewFull', $row['pegawai']))
                                        <a href="{{ route('pegawai.kartu', $row['pegawai']->id) }}" class="px-2.5 py-1 rounded-lg bg-[#FAF7FC] hover:bg-[#43125F] hover:text-white text-xs font-semibold">Kartu</a>
                                    @else
                                        <a href="{{ route('pegawai.publik', $row['pegawai']->id) }}" class="px-2.5 py-1 rounded-lg bg-[#FAF7FC] hover:bg-purple-50 text-xs font-semibold">Profil Publik</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-layouts.app>
