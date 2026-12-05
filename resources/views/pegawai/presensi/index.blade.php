<x-layouts.app title="Presensi Harian & Rekap" :breadcrumbs="[['label' => 'Presensi Harian']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Presensi Harian & Rekap Kehadiran</h1>
        <p class="text-xs text-gray-500 mt-1">
            Waktu pencatatan menggunakan jam server resmi Universitas (WIB).
            @if(!empty($shiftHariIni))
                Jadwal shift hari ini: <strong>{{ strtoupper($shiftHariIni->shift) }}</strong>
                @if($shiftHariIni->jam_mulai) ({{ $shiftHariIni->jam_mulai }}–{{ $shiftHariIni->jam_selesai }} WIB &middot; {{ $shiftHariIni->lokasi_pos }}) @endif.
            @else
                Jam masuk standar: {{ $jamMasukKerja }} WIB (toleransi {{ $toleransiMenit }} menit).
            @endif
        </p>
    </div>

    <!-- Kartu Absen Mobile-Friendly -->
    <div class="bg-[#1A1A1A] text-white rounded-2xl p-6 mb-6 border-b-4 border-[#FFD500]"
         x-data="{
             serverTs: {{ now()->timestamp * 1000 }},
             clientStart: Date.now(),
             clock: '{{ now()->format('H:i:s') }}',
             init() {
                 setInterval(() => {
                     const nowMs = this.serverTs + (Date.now() - this.clientStart);
                     const d = new Date(nowMs);
                     this.clock = d.toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }).replace(/\./g, ':');
                 }, 1000);
             }
         }">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div>
                <div class="text-xs text-gray-300">{{ now()->translatedFormat('l, d F Y') }}</div>
                <div class="text-4xl font-bold tracking-wider text-[#FFD500] mt-1 font-mono" x-text="clock + ' WIB'"></div>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    @if($presensiHariIni)
                        <x-badge :type="$presensiHariIni->status">{{ strtoupper($presensiHariIni->status) }}</x-badge>
                        <span class="text-gray-300">Masuk: <strong class="text-white">{{ $presensiHariIni->jam_masuk?->format('H:i:s') ?? '-' }}</strong></span>
                        <span class="text-gray-300">Keluar: <strong class="text-white">{{ $presensiHariIni->jam_keluar?->format('H:i:s') ?? '-' }}</strong></span>
                    @else
                        <x-badge type="neutral">Belum Melakukan Presensi Hari Ini</x-badge>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <form action="{{ route('presensi.masuk') }}" method="POST">
                    @csrf
                    <button type="submit"
                            @disabled($presensiHariIni !== null)
                            class="w-full sm:w-auto rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-6 py-3 text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        Absen Masuk
                    </button>
                </form>

                <form action="{{ route('presensi.keluar') }}" method="POST">
                    @csrf
                    <button type="submit"
                            @disabled(!$presensiHariIni || !$presensiHariIni->jam_masuk || $presensiHariIni->jam_keluar !== null)
                            class="w-full sm:w-auto rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-white font-bold px-6 py-3 text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        Absen Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Rekap Statistik Bulanan -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
        <div class="bg-white rounded-2xl border border-emerald-200 p-4 text-center">
            <div class="text-xs text-emerald-700 font-medium">Hadir</div>
            <div class="text-2xl font-bold text-emerald-900 mt-1">{{ $rekap['hadir'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4 text-center">
            <div class="text-xs text-amber-700 font-medium">Terlambat</div>
            <div class="text-2xl font-bold text-amber-900 mt-1">{{ $rekap['terlambat'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4 text-center">
            <div class="text-xs text-amber-700 font-medium">Izin</div>
            <div class="text-2xl font-bold text-amber-900 mt-1">{{ $rekap['izin'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-sky-200 p-4 text-center">
            <div class="text-xs text-sky-700 font-medium">Sakit</div>
            <div class="text-2xl font-bold text-sky-900 mt-1">{{ $rekap['sakit'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200 p-4 text-center col-span-2 sm:col-span-1">
            <div class="text-xs text-rose-700 font-medium">Alpa</div>
            <div class="text-2xl font-bold text-rose-900 mt-1">{{ $rekap['alpa'] }}</div>
        </div>
    </div>

    <!-- Tabel Riwayat Presensi Mandiri -->
    <x-card title="Riwayat Presensi Bulanan">
        <x-slot:actions>
            <form method="GET" class="flex items-center gap-2 text-xs">
                <select name="bulan" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($bulan == $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                    @endfor
                </select>
                <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                    @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                    @endfor
                </select>
            </form>
        </x-slot:actions>

        @if($riwayat->isEmpty())
            <x-empty-state title="Belum Ada Catatan Presensi" description="Belum ada data kehadiran pada bulan dan tahun yang dipilih." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Jam Masuk</th>
                            <th class="py-3 px-4">Jam Keluar</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($riwayat as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4 font-semibold">{{ $row->tanggal->translatedFormat('D, d M Y') }}</td>
                                <td class="py-3 px-4 font-mono text-xs">{{ $row->jam_masuk?->format('H:i:s') ?? '-' }}</td>
                                <td class="py-3 px-4 font-mono text-xs">{{ $row->jam_keluar?->format('H:i:s') ?? '-' }}</td>
                                <td class="py-3 px-4"><x-badge :type="$row->status">{{ strtoupper($row->status) }}</x-badge></td>
                                <td class="py-3 px-4 text-xs text-gray-600">{{ $row->keterangan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    @if(isset($jadwalShifts) && $jadwalShifts->isNotEmpty())
        <x-card title="Jadwal Shift Keamanan Saya (7 Hari Ke Depan)" class="mt-5">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-2.5 px-4">Tanggal</th>
                            <th class="py-2.5 px-4">Shift</th>
                            <th class="py-2.5 px-4">Jam Tugas</th>
                            <th class="py-2.5 px-4">Lokasi Pos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($jadwalShifts as $sh)
                            <tr class="{{ $sh->tanggal->isToday() ? 'bg-amber-50/70' : '' }}">
                                <td class="py-2.5 px-4 font-semibold">{{ $sh->tanggal->translatedFormat('l, d M Y') }}</td>
                                <td class="py-2.5 px-4">
                                    <x-badge :type="$sh->shift === 'libur' ? 'neutral' : 'unika'">{{ strtoupper($sh->shift) }}</x-badge>
                                </td>
                                <td class="py-2.5 px-4 font-mono">{{ $sh->jam_mulai ? "{$sh->jam_mulai} - {$sh->jam_selesai} WIB" : 'Libur Tugas' }}</td>
                                <td class="py-2.5 px-4 text-gray-600">{{ $sh->lokasi_pos }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</x-layouts.app>
