<x-layouts.app title="Presensi Harian & Rekap" :breadcrumbs="[['label' => 'Presensi Harian']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1F082E]">Presensi Harian &amp; Rekap Kehadiran</h1>
        <p class="text-xs text-gray-500 mt-1">
            Waktu pencatatan menggunakan jam server resmi Universitas (WIB).
            @if(!empty($shiftHariIni))
                Jadwal shift hari ini: <strong>{{ strtoupper($shiftHariIni->shift) }}</strong>
                @if($shiftHariIni->jam_mulai) ({{ $shiftHariIni->jam_mulai }}–{{ $shiftHariIni->jam_selesai }} WIB &middot; {{ $shiftHariIni->lokasi_pos }}) @endif.
            @elseif($isJadwalFleksibel)
                Jadwal Dosen bersifat <strong>fleksibel</strong> mengikuti jam mengajar &amp; tridharma (jam masuk referensi {{ $jamMasukKerja }} WIB).
            @else
                Jam kerja standar: {{ $jamMasukKerja }}–{{ $jamPulangKerja }} WIB (toleransi terlambat {{ $toleransiMenit }} mnt, batas mulai lembur +{{ $toleransiLemburMenit }} mnt).
            @endif
        </p>
    </div>

    <!-- Kartu Absen Mobile-Friendly -->
    <div class="bg-[#29093C] text-white rounded-2xl p-6 mb-6 border-b-4 border-[#FFCD00] shadow-sm"
         x-data="{
             serverTs: {{ now()->timestamp * 1000 }},
             clientStart: Date.now(),
             batasPulangTs: {{ $batasPulangTs ?? 'null' }},
             batasLemburTs: {{ $batasLemburTs ?? 'null' }},
             fleksibel: {{ $isJadwalFleksibel ? 'true' : 'false' }},
             statusPulang: '{{ $statusPulangSaatIni }}',
             selisihMenit: {{ $selisihMenitPulang }},
             clock: '{{ now()->format('H:i:s') }}',
             init() {
                 const updateClock = () => {
                     const nowMs = this.serverTs + (Date.now() - this.clientStart);
                     const d = new Date(nowMs);
                     this.clock = d.toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }).replace(/\./g, ':');
                     if (!this.fleksibel && this.batasPulangTs) {
                         if (nowMs < this.batasPulangTs) {
                             this.statusPulang = 'pulang_cepat';
                             this.selisihMenit = Math.max(1, Math.ceil((this.batasPulangTs - nowMs) / 60000));
                         } else if (this.batasLemburTs && nowMs > this.batasLemburTs) {
                             this.statusPulang = 'lembur';
                             this.selisihMenit = Math.max(1, Math.floor((nowMs - this.batasPulangTs) / 60000));
                         } else {
                             this.statusPulang = 'normal';
                             this.selisihMenit = 0;
                         }
                     }
                 };
                 updateClock();
                 setInterval(updateClock, 1000);
             }
         }">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div>
                <div class="text-xs text-purple-200">{{ now()->translatedFormat('l, d F Y') }}</div>
                <div class="text-4xl font-bold tracking-wider text-[#FDE047] mt-1 font-mono" x-text="clock + ' WIB'"></div>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    @if($presensiHariIni)
                        <x-badge :type="$presensiHariIni->status">{{ strtoupper($presensiHariIni->status) }}</x-badge>
                        <span class="text-purple-100">Masuk: <strong class="text-white">{{ $presensiHariIni->jam_masuk?->format('H:i:s') ?? '-' }}</strong></span>
                        <span class="text-purple-100">Keluar: <strong class="text-white">{{ $presensiHariIni->jam_keluar?->format('H:i:s') ?? '-' }}</strong></span>
                    @else
                        <x-badge type="neutral">Belum Melakukan Presensi Hari Ini</x-badge>
                    @endif
                </div>
            </div>

            <div class="flex flex-col items-stretch sm:items-end gap-2 w-full md:w-auto md:max-w-md">
                @if($presensiHariIni && $presensiHariIni->jam_masuk && !$presensiHariIni->jam_keluar)
                    <template x-if="!fleksibel && statusPulang === 'pulang_cepat'">
                        <div class="rounded-lg bg-orange-500/20 border border-orange-300/40 px-3 py-2 text-[11px] text-orange-100">
                            <strong>Pulang Cepat (<span x-text="selisihMenit"></span> mnt sebelum {{ $jamPulangKerja }} WIB):</strong>
                            Alasan pulang cepat wajib diisi sebelum menekan Absen Keluar.
                        </div>
                    </template>
                    <template x-if="!fleksibel && statusPulang === 'lembur'">
                        <div class="rounded-lg bg-purple-400/20 border border-purple-300/40 px-3 py-2 text-[11px] text-purple-100">
                            <strong>Lembur Otomatis (+<span x-text="selisihMenit"></span> mnt dari {{ $jamPulangKerja }} WIB):</strong>
                            Durasi lembur dihitung otomatis dari jam server.
                        </div>
                    </template>
                @endif

                <form action="{{ route('presensi.keluar') }}" method="POST" id="form-absen-keluar" class="w-full">
                    @csrf
                    @if($presensiHariIni && $presensiHariIni->jam_masuk && !$presensiHariIni->jam_keluar)
                        <div class="mb-2.5">
                            <label for="catatan_pulang" class="block text-[11px] font-medium text-purple-200 mb-1">
                                <span x-show="!fleksibel && statusPulang === 'pulang_cepat'">Alasan Pulang Cepat <span class="text-[#FFCD00]">* (Wajib)</span></span>
                                <span x-show="fleksibel || statusPulang !== 'pulang_cepat'">Catatan Tugas / Lembur (Opsional)</span>
                            </label>
                            <textarea id="catatan_pulang" name="catatan_pulang" rows="2"
                                      :required="!fleksibel && statusPulang === 'pulang_cepat'"
                                      placeholder="Contoh: Keperluan keluarga mendesak / menyelesaikan laporan akreditasi..."
                                      class="w-full rounded-xl bg-white/10 border border-white/25 text-white placeholder-purple-200/60 px-3 py-2 text-xs focus:outline-none focus:border-[#FFCD00]">{{ old('catatan_pulang') }}</textarea>
                            @error('catatan_pulang')
                                <p class="text-[11px] text-rose-300 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </form>

                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto justify-end">
                    <form action="{{ route('presensi.masuk') }}" method="POST">
                        @csrf
                        <button type="submit"
                                @disabled($presensiHariIni !== null)
                                class="w-full sm:w-auto rounded-xl bg-[#5B1C80] hover:bg-[#43125F] text-white border border-[#FFCD00]/60 font-bold px-6 py-3 text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                            Absen Masuk
                        </button>
                    </form>

                    <button type="submit" form="form-absen-keluar"
                            @disabled(!$presensiHariIni || !$presensiHariIni->jam_masuk || $presensiHariIni->jam_keluar !== null)
                            class="w-full sm:w-auto rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-white font-bold px-6 py-3 text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        Absen Keluar
                    </button>
                </div>
                <p class="text-[11px] text-purple-200/90 text-left sm:text-right">
                    @if(!$presensiHariIni)
                        * Lakukan <strong>Absen Masuk</strong> terlebih dahulu untuk mengaktifkan tombol Absen Keluar.
                    @elseif($presensiHariIni->jam_masuk && !$presensiHariIni->jam_keluar)
                        @if($isJadwalFleksibel)
                            * Anda sudah absen masuk — jadwal Dosen fleksibel, klik <strong>Absen Keluar</strong> saat selesai bertugas.
                        @else
                            * Anda sudah absen masuk — status Pulang Cepat atau Lembur dicatat otomatis dari jam server.
                        @endif
                    @elseif($presensiHariIni->jam_keluar)
                        * Presensi masuk &amp; keluar hari ini sudah lengkap tercatat
                        @if($presensiHariIni->status_pulang === 'pulang_cepat')
                            (Pulang Cepat {{ $presensiHariIni->menit_pulang_cepat }} mnt).
                        @elseif($presensiHariIni->status_pulang === 'lembur')
                            (Lembur +{{ $presensiHariIni->menit_lembur }} mnt).
                        @else
                            (Normal).
                        @endif
                    @endif
                </p>
            </div>
        </div>
    </div>

    <!-- Filter Rekap: Per Bulan, Custom Tanggal, & Keseluruhan -->
    <x-card class="mb-5" title="Filter Rekap Kehadiran" subtitle="Menampilkan data: {{ $labelPeriode }} ({{ $totalRekap }} hari tercatat)">
        <div x-data="{ mode: '{{ $modeFilter }}' }" class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="mode = 'bulan'"
                        :class="mode === 'bulan' ? 'bg-[#43125F] text-white border-[#340D4B]' : 'bg-[#FAF7FC] text-[#1F082E] border-gray-200 hover:bg-purple-50'"
                        class="rounded-xl border px-4 py-2 text-xs font-bold transition cursor-pointer">
                    Per Bulan
                </button>
                <button type="button" @click="mode = 'custom'"
                        :class="mode === 'custom' ? 'bg-[#43125F] text-white border-[#340D4B]' : 'bg-[#FAF7FC] text-[#1F082E] border-gray-200 hover:bg-purple-50'"
                        class="rounded-xl border px-4 py-2 text-xs font-bold transition cursor-pointer">
                    Custom Tanggal
                </button>
                <a href="{{ route('presensi.index', ['mode' => 'semua']) }}"
                   class="rounded-xl border px-4 py-2 text-xs font-bold transition {{ $modeFilter === 'semua' ? 'bg-[#43125F] text-white border-[#340D4B]' : 'bg-[#FAF7FC] text-[#1F082E] border-gray-200 hover:bg-purple-50' }}">
                    Keseluruhan Riwayat
                </a>
            </div>

            <!-- Form Filter Per Bulan -->
            <form method="GET" action="{{ route('presensi.index') }}" x-show="mode === 'bulan'" x-cloak
                  class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="mode" value="bulan">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Bulan</label>
                    <select name="bulan" class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected($bulan == $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tahun</label>
                    <select name="tahun" class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                        @for($y = now()->year - 2; $y <= now()->year + 1; $y++)
                            <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <button type="submit" class="rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-5 py-2 text-sm cursor-pointer">
                    Tampilkan Per Bulan
                </button>
            </form>

            <!-- Form Filter Custom Rentang Tanggal -->
            <form method="GET" action="{{ route('presensi.index') }}" x-show="mode === 'custom'" x-cloak
                  class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="mode" value="custom">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" required
                           class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="tanggal_selesai" value="{{ $tanggalSelesai }}" required
                           class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                </div>
                <button type="submit" class="rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-5 py-2 text-sm cursor-pointer">
                    Terapkan Rentang
                </button>
            </form>
        </div>
    </x-card>

    <!-- Rekap Statistik 5 Warna + Diagram Lingkaran -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        <div class="lg:col-span-2 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="rounded-2xl border-2 border-emerald-300 bg-emerald-50/70 p-4 text-center shadow-xs">
                    <div class="inline-flex items-center gap-1.5 text-xs text-emerald-800 font-semibold">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Hadir
                    </div>
                    <div class="text-2xl font-bold text-emerald-900 mt-1.5">{{ $rekap['hadir'] }}</div>
                </div>

                <div class="rounded-2xl border-2 border-orange-300 bg-orange-50/70 p-4 text-center shadow-xs">
                    <div class="inline-flex items-center gap-1.5 text-xs text-orange-800 font-semibold">
                        <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span> Terlambat
                    </div>
                    <div class="text-2xl font-bold text-orange-900 mt-1.5">{{ $rekap['terlambat'] }}</div>
                </div>

                <div class="rounded-2xl border-2 border-amber-300 bg-amber-50/70 p-4 text-center shadow-xs">
                    <div class="inline-flex items-center gap-1.5 text-xs text-amber-800 font-semibold">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Izin
                    </div>
                    <div class="text-2xl font-bold text-amber-900 mt-1.5">{{ $rekap['izin'] }}</div>
                </div>

                <div class="rounded-2xl border-2 border-sky-300 bg-sky-50/70 p-4 text-center shadow-xs">
                    <div class="inline-flex items-center gap-1.5 text-xs text-sky-800 font-semibold">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Sakit
                    </div>
                    <div class="text-2xl font-bold text-sky-900 mt-1.5">{{ $rekap['sakit'] }}</div>
                </div>

                <div class="rounded-2xl border-2 border-rose-300 bg-rose-50/70 p-4 text-center shadow-xs col-span-2 sm:col-span-1">
                    <div class="inline-flex items-center gap-1.5 text-xs text-rose-800 font-semibold">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Alpa
                    </div>
                    <div class="text-2xl font-bold text-rose-900 mt-1.5">{{ $rekap['alpa'] }}</div>
                </div>
            </div>

            <!-- Tabel Riwayat Presensi Mandiri -->
            <x-card title="Riwayat Presensi — {{ $labelPeriode }}">
                @if($riwayat->isEmpty())
                    <x-empty-state title="Belum Ada Catatan Presensi" description="Belum ada data kehadiran pada rentang periode yang dipilih." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Jam Masuk</th>
                                    <th class="py-3 px-4">Jam Keluar</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($riwayat as $row)
                                    @php
                                        $rowBorder = match ($row->status) {
                                            'hadir' => 'border-l-4 border-l-emerald-500',
                                            'terlambat' => 'border-l-4 border-l-orange-500 bg-orange-50/20',
                                            'izin' => 'border-l-4 border-l-amber-400 bg-amber-50/20',
                                            'sakit' => 'border-l-4 border-l-sky-500 bg-sky-50/20',
                                            'alpa' => 'border-l-4 border-l-rose-500 bg-rose-50/25',
                                            default => '',
                                        };
                                    @endphp
                                    <tr class="hover:bg-purple-50/40 {{ $rowBorder }}">
                                        <td class="py-3 px-4 font-semibold">{{ $row->tanggal->translatedFormat('D, d M Y') }}</td>
                                        <td class="py-3 px-4 font-mono text-xs">{{ $row->jam_masuk?->format('H:i:s') ?? '-' }}</td>
                                        <td class="py-3 px-4 font-mono text-xs">{{ $row->jam_keluar?->format('H:i:s') ?? '-' }}</td>
                                        <td class="py-3 px-4">
                                            <div class="flex flex-wrap items-center gap-1">
                                                <x-badge :type="$row->status">{{ strtoupper($row->status) }}</x-badge>
                                                @if($row->status_pulang === 'pulang_cepat')
                                                    <x-badge type="pulang_cepat">PULANG CEPAT (-{{ $row->menit_pulang_cepat }} mnt)</x-badge>
                                                @elseif($row->status_pulang === 'lembur')
                                                    <x-badge type="lembur">LEMBUR (+{{ $row->menit_lembur }} mnt)</x-badge>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-gray-600">
                                            <div>{{ $row->keterangan ?? '-' }}</div>
                                            @if($row->catatan_pulang)
                                                <div class="text-[11px] text-purple-700 mt-0.5">Catatan pulang: {{ $row->catatan_pulang }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Diagram Lingkaran Kehadiran -->
        <div class="lg:col-span-1">
            <x-card title="Diagram Proporsi Kehadiran" subtitle="{{ $labelPeriode }}">
                @if($totalRekap > 0)
                    <div class="max-w-[260px] mx-auto my-2">
                        <canvas id="presensiDoughnutChart" height="240"></canvas>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 space-y-2 text-xs">
                        @php
                            $legendItems = [
                                ['label' => 'Hadir', 'count' => $rekap['hadir'], 'dot' => 'bg-emerald-500', 'text' => 'text-emerald-800'],
                                ['label' => 'Terlambat', 'count' => $rekap['terlambat'], 'dot' => 'bg-orange-500', 'text' => 'text-orange-800'],
                                ['label' => 'Izin', 'count' => $rekap['izin'], 'dot' => 'bg-amber-500', 'text' => 'text-amber-800'],
                                ['label' => 'Sakit', 'count' => $rekap['sakit'], 'dot' => 'bg-sky-500', 'text' => 'text-sky-800'],
                                ['label' => 'Alpa', 'count' => $rekap['alpa'], 'dot' => 'bg-rose-500', 'text' => 'text-rose-800'],
                            ];
                        @endphp
                        @foreach($legendItems as $lg)
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-2 font-medium {{ $lg['text'] }}">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $lg['dot'] }}"></span>
                                    {{ $lg['label'] }}
                                </span>
                                <span class="font-bold text-[#1F082E]">
                                    {{ $lg['count'] }} ({{ round(($lg['count'] / $totalRekap) * 100, 1) }}%)
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-empty-state title="Grafik Kosong" description="Belum ada data presensi pada periode ini untuk ditampilkan pada diagram lingkaran." />
                @endif
            </x-card>
        </div>
    </div>

    @if(isset($jadwalShifts) && $jadwalShifts->isNotEmpty())
        <x-card title="Jadwal Shift Keamanan Saya (7 Hari Ke Depan)" class="mt-5">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#FAF7FC]">
                            <th class="py-2.5 px-4">Tanggal</th>
                            <th class="py-2.5 px-4">Shift</th>
                            <th class="py-2.5 px-4">Jam Tugas</th>
                            <th class="py-2.5 px-4">Lokasi Pos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($jadwalShifts as $sh)
                            <tr class="{{ $sh->tanggal->isToday() ? 'bg-purple-50/70' : '' }}">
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

    @if($totalRekap > 0)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const canvas = document.getElementById('presensiDoughnutChart');
                if (!canvas || !window.Chart) return;

                new window.Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'],
                        datasets: [{
                            data: [
                                {{ $rekap['hadir'] }},
                                {{ $rekap['terlambat'] }},
                                {{ $rekap['izin'] }},
                                {{ $rekap['sakit'] }},
                                {{ $rekap['alpa'] }},
                            ],
                            backgroundColor: ['#10B981', '#F97316', '#F59E0B', '#0EA5E9', '#EF4444'],
                            borderColor: '#FFFFFF',
                            borderWidth: 2,
                        }]
                    },
                    options: {
                        cutout: '60%',
                        plugins: {
                            legend: { display: false },
                        }
                    }
                });
            });
        </script>
    @endif
</x-layouts.app>
