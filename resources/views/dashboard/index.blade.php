<x-layouts.app title="Dashboard" :breadcrumbs="[['label' => 'Dashboard']]">
    <!-- Sambutan -->
    <div class="bg-[#29093C] text-white rounded-2xl p-6 mb-6 border-b-4 border-[#FFCD00] flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <x-avatar :pegawai="$pegawai" :name="$user->name" size="xl" :border="true" />
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-[#FFCD00] text-[#29093C] text-[11px] font-bold mb-2">
                    {{ $user->roleLabel() }}
                </div>
                <h1 class="text-xl sm:text-2xl font-bold">Selamat Datang, {{ $pegawai?->nama_bergelar ?? $user->name }}</h1>
                <p class="text-xs text-gray-300 mt-1">
                    NIP: {{ $user->nip_nidn }} &middot;
                    {{ $pegawai?->unitKerja?->nama ?? 'Universitas Katolik Soegijapranata' }}
                </p>
            </div>
        </div>
        <div class="text-left md:text-right text-xs text-gray-300">
            <div class="font-semibold text-white">{{ now()->translatedFormat('l, d F Y') }}</div>
            <div>Kampus Bendan Duwur, Semarang</div>
        </div>
    </div>

    <!-- Ringkasan Pribadi (Semua Role yang memiliki data pegawai) -->
    @if($pegawai)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('presensi.index') }}" class="block hover:opacity-95">
                <x-stat-card label="Presensi Hari Ini"
                    :value="$presensiHariIni ? strtoupper($presensiHariIni->status) : 'Belum Absen'"
                    :sub="$presensiHariIni?->jam_masuk ? 'Masuk: ' . $presensiHariIni->jam_masuk->format('H:i') . ' WIB' : 'Klik untuk absen masuk'"
                    :accent="true" />
            </a>
            <a href="{{ route('presensi.index') }}" class="block hover:opacity-95">
                <x-stat-card label="Kehadiran Bulan Ini"
                    :value="$rekapPribadi['hadir'] . ' Hari'"
                    :sub="'Terlambat: ' . $rekapPribadi['terlambat'] . ' kali'" />
            </a>
            <a href="{{ route('cuti.index') }}" class="block hover:opacity-95">
                <x-stat-card label="Sisa Kuota Cuti Tahunan"
                    :value="$sisaCuti . ' Hari'"
                    sub="Tahun berjalan {{ now()->year }}" />
            </a>
            <a href="{{ route('struktur.saya') }}" class="block hover:opacity-95">
                <x-stat-card label="Atasan Langsung"
                    :value="$pegawai->atasan?->nama_lengkap ?? 'Pimpinan'"
                    :sub="$pegawai->atasan?->ringkasan_jabatan ?? 'Langsung Yayasan'" />
            </a>
        </div>
    @endif

    @if($pegawai?->tipe_pegawai === 'dosen')
        <x-card title="Jadwal & Catatan Mendatang" subtitle="Pengingat pribadi dosen">
            <x-slot:actions>
                <a href="{{ route('jadwal.index') }}" class="rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white px-3 py-1.5 text-xs font-semibold">
                    Kelola Jadwal
                </a>
            </x-slot:actions>

            @if($jadwalMendatang->isEmpty())
                <x-empty-state title="Belum Ada Jadwal" description="Tambahkan kegiatan agar muncul di dashboard dan mendapat pengingat." />
            @else
                <div class="space-y-3">
                    @foreach($jadwalMendatang as $jadwal)
                        <div class="rounded-xl border border-gray-200 bg-[#FAF7FC] p-3">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                                <div class="font-semibold text-sm text-[#1F082E]">{{ $jadwal->judul }}</div>
                                <div class="text-xs font-medium text-[#43125F] whitespace-nowrap">
                                    {{ $jadwal->waktu_mulai->translatedFormat('D, d M Y H:i') }} WIB
                                </div>
                            </div>
                            @if($jadwal->catatan)
                                <p class="text-xs text-gray-600 mt-1">{{ $jadwal->catatan }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    @endif

    <!-- DASHBOARD KHUSUS ADMIN SDM (LPSDM) -->
    @if($role === 'admin_sdm')
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <x-stat-card label="Total Pegawai Aktif" :value="$dataRole['total_pegawai'] ?? 0" sub="Seluruh unit kerja Unika" />
            <x-stat-card label="Dosen vs Tendik" :value="($dataRole['total_dosen'] ?? 0) . ' / ' . ($dataRole['total_tendik'] ?? 0)" sub="Dosen / Tenaga Kependidikan" />
            <x-stat-card label="Kontrak Berakhir <= 90 Hari"
                :value="($dataRole['kontrak_30']->count() + $dataRole['kontrak_60']->count() + $dataRole['kontrak_90']->count())"
                sub="30h: {{ $dataRole['kontrak_30']->count() }} | 60h: {{ $dataRole['kontrak_60']->count() }} | 90h: {{ $dataRole['kontrak_90']->count() }}"
                :accent="true" />
            <x-stat-card label="Pegawai Baru (90 Hari)" :value="$dataRole['pegawai_baru'] ?? 0" sub="Bergabung 3 bulan terakhir" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
            <x-card title="Sebaran Pegawai per Unit Kerja Induk">
                <canvas id="sdmUnitChart" height="190"></canvas>
            </x-card>

            <x-card title="Monitoring Kontrak Hampir Habis" x-data="{ tab: '30' }">
                <div class="flex gap-2 mb-3 text-xs">
                    <button type="button" @click="tab = '30'" :class="tab === '30' ? 'bg-[#43125F] text-white' : 'bg-[#FAF7FC] text-gray-600'" class="px-3 py-1.5 rounded-lg font-bold cursor-pointer">
                        &le; 30 Hari ({{ $dataRole['kontrak_30']->count() }})
                    </button>
                    <button type="button" @click="tab = '60'" :class="tab === '60' ? 'bg-[#43125F] text-white' : 'bg-[#FAF7FC] text-gray-600'" class="px-3 py-1.5 rounded-lg font-bold cursor-pointer">
                        31-60 Hari ({{ $dataRole['kontrak_60']->count() }})
                    </button>
                    <button type="button" @click="tab = '90'" :class="tab === '90' ? 'bg-[#43125F] text-white' : 'bg-[#FAF7FC] text-gray-600'" class="px-3 py-1.5 rounded-lg font-bold cursor-pointer">
                        61-90 Hari ({{ $dataRole['kontrak_90']->count() }})
                    </button>
                </div>

                @foreach(['30' => 'kontrak_30', '60' => 'kontrak_60', '90' => 'kontrak_90'] as $kKey => $kField)
                    <div x-show="tab === '{{ $kKey }}'" class="space-y-2 max-h-60 overflow-y-auto">
                        @forelse($dataRole[$kField] as $ktr)
                            <a href="{{ route('pegawai.kartu', $ktr->pegawai_id) }}" class="flex items-center justify-between gap-3 rounded-xl bg-[#FAF7FC] hover:bg-purple-50 px-3 py-2 text-xs">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <x-avatar :pegawai="$ktr->pegawai" size="sm" />
                                    <div class="min-w-0">
                                        <div class="font-semibold text-[#1F082E] truncate">{{ $ktr->pegawai->nama_bergelar }}</div>
                                        <div class="text-gray-500 truncate">{{ $ktr->pegawai->unitKerja?->nama }}</div>
                                    </div>
                                </div>
                                <x-badge :type="$kKey === '30' ? 'danger' : 'warning'">
                                    {{ $ktr->tanggal_selesai->translatedFormat('d M Y') }}
                                </x-badge>
                            </a>
                        @empty
                            <p class="text-xs text-gray-400 py-4 text-center">Tidak ada kontrak berakhir pada rentang ini.</p>
                        @endforelse
                    </div>
                @endforeach
            </x-card>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const ctx = document.getElementById('sdmUnitChart');
                if (ctx && window.Chart) {
                    const units = @json($dataRole['per_unit']->values());
                    new window.Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: units.map(u => u.kode),
                            datasets: [{
                                label: 'Jumlah Pegawai',
                                data: units.map(u => u.pegawai_count),
                                backgroundColor: '#43125F',
                                borderColor: '#29093C',
                                borderWidth: 1,
                                borderRadius: 6
                            }]
                        },
                        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
                    });
                }
            });
        </script>

    <!-- DASHBOARD EKSEKUTIF PIMPINAN (REKTOR / WAREK / KEPALA BIRO) -->
    @elseif($role === 'pimpinan')
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <x-stat-card label="Total Pegawai Universitas" :value="$dataRole['total_pegawai'] ?? 0" sub="Dosen: {{ $dataRole['total_dosen'] ?? 0 }} | Tendik: {{ $dataRole['total_tendik'] ?? 0 }}" />
            <x-stat-card label="Tingkat Kehadiran Bulan Ini" :value="($dataRole['tingkat_kehadiran'] ?? 0) . '%'" sub="Rata-rata seluruh unit kerja" />
            <x-stat-card label="Anggaran Gaji ({{ $dataRole['periode_anggaran'] ?? '-' }})"
                :value="'Rp ' . number_format($dataRole['anggaran_gaji_bulan_ini'] ?? 0, 0, ',', '.')"
                sub="Realisasi periode terakhir" :accent="true" />
            <a href="{{ route('pencarian.index') }}" class="block">
                <x-stat-card label="Pencarian Pegawai & Profil" value="Buka Direktori" sub="Termasuk rincian gaji resmi" />
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
            <x-card title="Sebaran Pegawai per Unit Kerja / Biro / Fakultas">
                <canvas id="pimpinanUnitChart" height="190"></canvas>
            </x-card>
            <x-card title="Rasio Dosen vs Tenaga Kependidikan">
                <div class="max-w-xs mx-auto">
                    <canvas id="pimpinanRasioChart" height="190"></canvas>
                </div>
            </x-card>
            <x-card title="Tren Tingkat Kehadiran 6 Bulan Terakhir (%)">
                <canvas id="pimpinanHadirChart" height="180"></canvas>
            </x-card>
            <x-card title="Tren Realisasi Anggaran Gaji per Bulan (Rp)">
                <canvas id="pimpinanGajiChart" height="180"></canvas>
            </x-card>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Chart) return;
                const unitData = @json($dataRole['chart_unit']);
                const hadirData = @json($dataRole['chart_kehadiran']);
                const gajiData = @json($dataRole['chart_gaji']);

                new window.Chart(document.getElementById('pimpinanUnitChart'), {
                    type: 'bar',
                    data: {
                        labels: unitData.map(i => i.nama),
                        datasets: [{ label: 'Pegawai', data: unitData.map(i => i.jumlah), backgroundColor: '#43125F', borderRadius: 6 }]
                    },
                    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
                });

                new window.Chart(document.getElementById('pimpinanRasioChart'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Dosen', 'Tendik'],
                        datasets: [{ data: [{{ $dataRole['total_dosen'] ?? 0 }}, {{ $dataRole['total_tendik'] ?? 0 }}], backgroundColor: ['#43125F', '#FFCD00'] }]
                    }
                });

                new window.Chart(document.getElementById('pimpinanHadirChart'), {
                    type: 'line',
                    data: {
                        labels: hadirData.map(i => i.label),
                        datasets: [{ label: 'Kehadiran (%)', data: hadirData.map(i => i.persen), borderColor: '#43125F', backgroundColor: '#FFCD00', tension: 0.3, fill: false }]
                    },
                    options: { scales: { y: { min: 0, max: 100 } } }
                });

                new window.Chart(document.getElementById('pimpinanGajiChart'), {
                    type: 'bar',
                    data: {
                        labels: gajiData.map(i => i.label),
                        datasets: [{ label: 'Anggaran Gaji', data: gajiData.map(i => i.anggaran), backgroundColor: '#5E1D84', borderColor: '#29093C', borderWidth: 1, borderRadius: 6 }]
                    },
                    options: { scales: { y: { beginAtZero: true } } }
                });
            });
        </script>

    <!-- DASHBOARD DEKAN -->
    @elseif($role === 'atasan' && ($dataRole['is_dekan'] ?? false))
        <div class="mb-4">
            <h2 class="text-lg font-bold text-[#1F082E]">Ringkasan Fakultas</h2>
            <p class="text-xs text-gray-500">Pemantauan pegawai dan aktivitas akademik di seluruh unit fakultas.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <x-stat-card label="Pegawai Aktif Fakultas" :value="$dataRole['total_pegawai']" sub="Dosen: {{ $dataRole['total_dosen'] }} | Tendik: {{ $dataRole['total_tendik'] }}" />
            <x-stat-card label="Program Studi" :value="$dataRole['jumlah_prodi']" sub="Unit program studi di bawah fakultas" />
            <x-stat-card label="Kehadiran Bulan Ini" :value="$dataRole['tingkat_kehadiran'] . '%'" sub="Rata-rata presensi fakultas" :accent="true" />
            <x-stat-card label="Pengajuan Menunggu" :value="$dataRole['cuti_menunggu'] + $dataRole['sks_menunggu']" sub="Cuti: {{ $dataRole['cuti_menunggu'] }} | SKS: {{ $dataRole['sks_menunggu'] }}" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
            <x-card title="Sebaran Pegawai per Program Studi">
                <canvas id="dekanProgramChart" height="190"></canvas>
            </x-card>
            <x-card title="Tren Kehadiran Fakultas 6 Bulan Terakhir (%)">
                <canvas id="dekanAttendanceChart" height="190"></canvas>
            </x-card>
        </div>

        <p class="text-xs text-gray-500 mb-6">
            Jumlah pengajuan menunggu merupakan ringkasan pemantauan fakultas. Hak persetujuan tetap mengikuti atasan langsung.
        </p>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Chart) return;

                const programData = @json($dataRole['chart_program']);
                const attendanceData = @json($dataRole['chart_kehadiran']);

                new window.Chart(document.getElementById('dekanProgramChart'), {
                    type: 'bar',
                    data: {
                        labels: programData.map(unit => unit.nama),
                        datasets: [{
                            label: 'Pegawai Aktif',
                            data: programData.map(unit => unit.jumlah),
                            backgroundColor: '#43125F',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });

                new window.Chart(document.getElementById('dekanAttendanceChart'), {
                    type: 'line',
                    data: {
                        labels: attendanceData.map(month => month.label),
                        datasets: [{
                            label: 'Kehadiran (%)',
                            data: attendanceData.map(month => month.persen),
                            borderColor: '#43125F',
                            backgroundColor: '#FFCD00',
                            tension: 0.3,
                            fill: false
                        }]
                    },
                    options: { scales: { y: { min: 0, max: 100 } } }
                });
            });
        </script>

    <!-- DASHBOARD ATASAN -->
    @elseif($role === 'atasan')
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <a href="{{ route('atasan.tim.index') }}" class="block"><x-stat-card label="Anggota Tim Unit" :value="$dataRole['jumlah_bawahan'] ?? 0" sub="Lihat presensi & daftar tim" /></a>
            <a href="{{ route('atasan.cuti.index') }}" class="block"><x-stat-card label="Cuti Menunggu Persetujuan" :value="$dataRole['cuti_menunggu'] ?? 0" sub="Klik untuk tinjau permohonan" :accent="true" /></a>
            <a href="{{ route('atasan.sks.index') }}" class="block"><x-stat-card label="Verifikasi SKS Menunggu" :value="$dataRole['sks_menunggu'] ?? 0" sub="Klik untuk verifikasi SKS" /></a>
        </div>
    @elseif($role === 'admin_payroll')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <x-stat-card label="Pegawai Masuk Penggajian" :value="$dataRole['total_pegawai_aktif'] ?? 0" sub="Pegawai berstatus aktif" />
            <a href="{{ route('payroll.proses.index') }}" class="block">
                <x-stat-card label="Periode Penggajian Terakhir"
                    :value="$dataRole['periode_terakhir']?->periode_label ?? 'Belum Ada'"
                    :sub="'Status: ' . strtoupper($dataRole['periode_terakhir']?->status ?? '-')" :accent="true" />
            </a>
        </div>
    @elseif($role === 'super_admin')
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
            <x-stat-card label="Total Akun Terdaftar" :value="$dataRole['total_user'] ?? 0" />
            <x-stat-card label="Akun Aktif" :value="$dataRole['user_aktif'] ?? 0" />
            <x-stat-card label="Akun Diblokir" :value="$dataRole['user_blokir'] ?? 0" />
            <x-stat-card label="Aktivitas Audit Hari Ini" :value="$dataRole['log_hari_ini'] ?? 0" :accent="true" />
        </div>
    @endif

    <!-- Pengumuman Terbaru -->
    <x-card title="Pengumuman Internal Universitas" subtitle="Informasi resmi dari Rektorat, LPSDM, dan BAK">
        @if($pengumuman->isEmpty())
            <x-empty-state title="Belum Ada Pengumuman" description="Belum ada pengumuman internal yang diterbitkan." />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($pengumuman as $info)
                    <div class="rounded-xl border border-gray-200 bg-[#FAF7FC] p-4">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <x-badge :type="$info->prioritas === 'mendesak' ? 'danger' : ($info->prioritas === 'penting' ? 'warning' : 'info')">
                                {{ strtoupper($info->prioritas) }} &middot; {{ strtoupper($info->kategori) }}
                            </x-badge>
                            <span class="text-[11px] text-gray-500">{{ $info->tanggal_terbit->translatedFormat('d M Y') }}</span>
                        </div>
                        <h3 class="text-sm font-bold text-[#1F082E] mb-1">{{ $info->judul }}</h3>
                        <p class="text-xs text-gray-600 leading-relaxed">{{ $info->isi }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>
</x-layouts.app>
