<x-layouts.app title="Kartu Profil Pegawai — {{ $pegawai->nama_lengkap }}"
    :breadcrumbs="[['label' => 'Direktori Pegawai', 'url' => route('pencarian.index')], ['label' => 'Kartu Profil']]">

    <!-- Header Kartu Profil -->
    <div class="bg-[#29093C] text-white rounded-2xl p-6 mb-5 border-b-4 border-[#FFCD00] shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <x-avatar :pegawai="$pegawai" size="xl" :border="true" />
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <x-badge type="unika">{{ strtoupper($pegawai->tipe_pegawai) }}</x-badge>
                        <x-badge :type="$pegawai->is_aktif ? 'aktif' : 'nonaktif'">{{ $pegawai->is_aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                        <span class="text-xs text-gray-300 capitalize">{{ str_replace('_', ' ', $pegawai->status_kepegawaian) }}</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold">{{ $pegawai->nama_bergelar }}</h1>
                    <div class="text-xs text-gray-300 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                        <span>NIP: <strong class="text-white font-mono">{{ $pegawai->nip }}</strong></span>
                        @if($pegawai->nidn)
                            <span>NIDN: <strong class="text-white font-mono">{{ $pegawai->nidn }}</strong></span>
                        @endif
                        <span>Golongan: <strong class="text-white">{{ $pegawai->golongan ?? '-' }}</strong></span>
                    </div>
                </div>
            </div>

            @if(auth()->user()->hasRole('admin_sdm'))
                <a href="{{ route('admin.pegawai.edit', $pegawai->id) }}"
                   class="inline-flex items-center justify-center rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-4 py-2 text-xs shrink-0">
                    Ubah Data Pegawai
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Kolom Kiri: Struktur Jabatan, Atasan, dan Informasi Kepegawaian --}}
        <div class="space-y-5 lg:col-span-1">
            <x-card title="Posisi & Struktur Organisasi">
                <div class="space-y-3 text-sm">
                    <div>
                        <div class="text-xs text-gray-500 mb-1">Hierarki Unit Kerja</div>
                        <div class="flex flex-wrap items-center gap-1 text-xs">
                            @foreach($jalurUnit as $idx => $u)
                                @if($idx > 0) <span class="text-gray-400">&rsaquo;</span> @endif
                                <span class="px-2 py-0.5 rounded bg-[#FAF7FC] font-medium text-[#1F082E]">{{ $u->nama }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-500 mb-1">Jabatan Aktif ({{ $pegawai->jabatans->count() }})</div>
                        <div class="space-y-1.5">
                            @forelse($pegawai->jabatans as $jab)
                                <div class="flex items-center justify-between rounded-xl bg-[#FAF7FC] px-3 py-2">
                                    <div>
                                        <div class="font-semibold text-xs text-[#1F082E]">{{ $jab->nama }}</div>
                                        <div class="text-[11px] text-gray-500 capitalize">{{ $jab->jenis }}</div>
                                    </div>
                                    @if($jab->pivot->is_utama)
                                        <x-badge type="unika">Utama</x-badge>
                                    @else
                                        <x-badge type="neutral">Rangkap</x-badge>
                                    @endif
                                </div>
                            @empty
                                <span class="text-xs text-gray-500">Belum ada jabatan</span>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-500">Atasan Langsung</div>
                        @if($pegawai->atasan)
                            @php
                                $atasanCardUrl = auth()->user()->can('viewFull', $pegawai->atasan)
                                    ? route('pegawai.kartu', $pegawai->atasan->id)
                                    : route('pegawai.publik', $pegawai->atasan->id);
                            @endphp
                            <a href="{{ $atasanCardUrl }}"
                               class="mt-1 block rounded-xl border border-gray-200 px-3 py-2 hover:bg-purple-50">
                                <div class="text-xs font-semibold text-[#1F082E]">{{ $pegawai->atasan->nama_bergelar }}</div>
                                <div class="text-[11px] text-gray-500">{{ $pegawai->atasan->ringkasan_jabatan }}</div>
                            </a>
                        @else
                            <div class="text-xs font-medium text-gray-700 mt-0.5">Pimpinan Tertinggi / Langsung Yayasan</div>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100 text-xs">
                        <div>
                            <div class="text-gray-500">Tanggal Masuk</div>
                            <div class="font-semibold">{{ $pegawai->tanggal_masuk?->translatedFormat('d M Y') }}</div>
                        </div>
                        @if($bolehLihatKontrak ?? true)
                            <div>
                                <div class="text-gray-500">Masa Kontrak</div>
                                @if($pegawai->kontrakAktif)
                                    <div class="font-semibold">s.d. {{ $pegawai->kontrakAktif->tanggal_selesai->translatedFormat('d M Y') }}</div>
                                @else
                                    <div class="font-semibold capitalize">{{ $pegawai->status_kepegawaian === 'tetap' ? 'Pegawai Tetap' : '-' }}</div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 border-t border-gray-100 text-xs space-y-1">
                        <div><span class="text-gray-500">Email:</span> <span class="font-medium">{{ $pegawai->email_institusi ?? '-' }}</span></div>
                        @if($bolehLihatKontrak ?? true)
                            <div><span class="text-gray-500">No. HP:</span> <span class="font-medium">{{ $pegawai->no_hp ?? '-' }}</span></div>
                        @endif
                    </div>
                </div>
            </x-card>

            @if($pegawai->bawahan->isNotEmpty())
                <x-card title="Bawahan Langsung ({{ $pegawai->bawahan->count() }})">
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @foreach($pegawai->bawahan as $b)
                            @php
                                $bawahanCardUrl = auth()->user()->can('viewFull', $b)
                                    ? route('pegawai.kartu', $b->id)
                                    : route('pegawai.publik', $b->id);
                            @endphp
                            <a href="{{ $bawahanCardUrl }}" class="block px-3 py-2 rounded-xl bg-[#FAF7FC] hover:bg-purple-50 text-xs">
                                <div class="font-semibold text-[#1F082E]">{{ $b->nama_bergelar }}</div>
                                @if(auth()->user()->can('viewFull', $b))
                                    <div class="text-gray-500">{{ $b->nip }}</div>
                                @else
                                    <div class="text-gray-500">{{ $b->ringkasan_jabatan }}</div>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>

        <!-- Kolom Kanan: Presensi & Rincian Pendapatan (Sesuai Policy) -->
        <div class="space-y-5 lg:col-span-2">
            <x-card :title="($bolehLihatPresensiHarian ?? true) ? 'Presensi Hari Ini & Rekap Bulan Berjalan' : 'Rekap Presensi Bulan Berjalan'">
                <x-slot:actions>
                    <form method="GET" class="flex items-center gap-2 text-xs">
                        <select name="bulan" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2 py-1">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected($bulan == $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                            @endfor
                        </select>
                        <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2 py-1">
                            @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                                <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                            @endfor
                        </select>
                    </form>
                </x-slot:actions>

                @if($bolehLihatPresensiHarian ?? true)
                    <div class="mb-4 rounded-xl bg-[#FAF7FC] p-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs">
                            <span class="text-gray-500">Status Presensi Hari Ini ({{ now()->translatedFormat('d M Y') }}):</span>
                        </div>
                        @if($presensiHariIni)
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <x-badge :type="$presensiHariIni->status">{{ strtoupper($presensiHariIni->status) }}</x-badge>
                                @if($presensiHariIni->status_pulang === 'pulang_cepat')
                                    <x-badge type="pulang_cepat">PULANG CEPAT (-{{ $presensiHariIni->menit_pulang_cepat }} mnt)</x-badge>
                                @elseif($presensiHariIni->status_pulang === 'lembur')
                                    <x-badge type="lembur">LEMBUR (+{{ $presensiHariIni->menit_lembur }} mnt)</x-badge>
                                @endif
                                <span>Masuk: <strong>{{ $presensiHariIni->jam_masuk?->format('H:i') ?? '-' }}</strong></span>
                                <span>Keluar: <strong>{{ $presensiHariIni->jam_keluar?->format('H:i') ?? '-' }}</strong></span>
                            </div>
                        @else
                            <x-badge type="neutral">Belum Absen Hari Ini</x-badge>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-center">
                        <div class="text-xs text-emerald-700">Hadir</div>
                        <div class="text-xl font-bold text-emerald-900">{{ $rekapPresensi['hadir'] }}</div>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-center">
                        <div class="text-xs text-amber-700">Terlambat</div>
                        <div class="text-xl font-bold text-amber-900">{{ $rekapPresensi['terlambat'] }}</div>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-center">
                        <div class="text-xs text-amber-700">Izin</div>
                        <div class="text-xl font-bold text-amber-900">{{ $rekapPresensi['izin'] }}</div>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-center">
                        <div class="text-xs text-sky-700">Sakit</div>
                        <div class="text-xl font-bold text-sky-900">{{ $rekapPresensi['sakit'] }}</div>
                    </div>
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-center">
                        <div class="text-xs text-rose-700">Alpa</div>
                        <div class="text-xl font-bold text-rose-900">{{ $rekapPresensi['alpa'] }}</div>
                    </div>
                </div>
            </x-card>

            @if($bolehLihatGaji && $rincianGaji)
                @php
                    $statusGaji = $rincianGaji['status_penggajian'] ?? 'estimasi';
                    $badgeType = match ($statusGaji) {
                        'released' => 'disetujui',
                        'locked' => 'warning',
                        'draft' => 'warning',
                        default => 'neutral',
                    };
                    $badgeLabel = match ($statusGaji) {
                        'released' => 'Dirilis (Slip Resmi)',
                        'locked' => 'Terkunci (Locked)',
                        'draft' => 'Draft',
                        default => 'Simulasi / Estimasi',
                    };
                @endphp
                <x-card title="Rincian Pendapatan & Tunjangan" subtitle="Periode {{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}">
                    <x-slot:actions>
                        <x-badge :type="$badgeType">{{ $badgeLabel }}</x-badge>
                    </x-slot:actions>

                    @if($rincianGaji['potongan_melebihi_pendapatan'] ?? false)
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                            <strong>Perhatian:</strong> Total potongan melebihi total pendapatan pada periode ini (selisih Rp {{ number_format($rincianGaji['selisih_defisit'] ?? ($rincianGaji['rincian']['selisih_defisit'] ?? 0), 0, ',', '.') }}), sehingga total diterima dibulatkan menjadi Rp 0.
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div class="rounded-xl border border-gray-200 p-4">
                            <div class="text-xs font-bold uppercase text-emerald-700 mb-2">Komponen Pendapatan</div>
                            <div class="space-y-2 text-xs">
                                @foreach($rincianGaji['rincian']['pendapatan'] ?? [] as $item)
                                    <div class="flex justify-between gap-2">
                                        <span class="text-gray-600">{{ $item['nama'] }}</span>
                                        <span class="font-semibold text-[#1F082E]">Rp {{ number_format($item['nominal'], 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200 p-4">
                            <div class="text-xs font-bold uppercase text-rose-700 mb-2">Komponen Potongan</div>
                            <div class="space-y-2 text-xs">
                                @forelse($rincianGaji['rincian']['potongan'] ?? [] as $item)
                                    <div class="flex justify-between gap-2">
                                        <span class="text-gray-600">{{ $item['nama'] }}</span>
                                        <span class="font-semibold text-rose-700">- Rp {{ number_format($item['nominal'], 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <div class="text-gray-400">Tidak ada potongan pada periode ini.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-[#29093C] text-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="text-xs text-gray-300">Total Gaji Bersih Diterima</div>
                            <div class="text-xs text-gray-400">Bank {{ $pegawai->nama_bank ?? '-' }} &middot; Rek: {{ $pegawai->no_rekening ?? '-' }}</div>
                        </div>
                        <div class="text-2xl font-bold text-[#FDE047]">
                            Rp {{ number_format($rincianGaji['total_diterima'], 0, ',', '.') }}
                        </div>
                    </div>
                </x-card>
            @elseif($bolehLihatGaji && ($gajiBelumRilis ?? false))
                <x-card title="Rincian Pendapatan & Tunjangan" subtitle="Periode {{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}">
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 flex items-center gap-3">
                        <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Rincian gaji periode ini belum dirilis oleh Admin Payroll (BAK). Rincian gaji pribadi hanya dapat dilihat setelah status periode berstatus <strong>Dirilis (Released)</strong>.</span>
                    </div>
                </x-card>
            @elseif($bolehLihatGaji && !empty($gajiError))
                <x-card title="Rincian Pendapatan & Tunjangan" subtitle="Periode {{ \Carbon\Carbon::create()->month($bulan)->translatedFormat('F') }} {{ $tahun }}">
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                        <strong>Komponen gaji belum lengkap:</strong> {{ $gajiError }}
                    </div>
                </x-card>
            @else
                <x-card title="Informasi Finansial">
                    <div class="rounded-xl bg-[#FAF7FC] border border-gray-200 p-4 text-xs text-gray-600 flex items-center gap-3">
                        <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Rincian gaji bersifat rahasia dan hanya dapat diakses oleh <strong>Pimpinan Universitas</strong>, <strong>Admin Payroll (BAK)</strong>, serta pemilik data.</span>
                    </div>
                </x-card>
            @endif

            @if(($bolehLihatKontrak ?? true) && $pegawai->riwayatJabatan->isNotEmpty())
                <x-card title="Riwayat Jabatan & Mutasi">
                    <div class="space-y-2 text-xs">
                        @foreach($pegawai->riwayatJabatan as $rw)
                            <div class="flex items-start justify-between border-b border-gray-100 pb-2 last:border-0">
                                <div>
                                    <div class="font-semibold text-[#1F082E]">{{ $rw->jabatan_nama }} &middot; <span class="text-gray-600">{{ $rw->unit_nama }}</span></div>
                                    <div class="text-gray-500 capitalize">{{ $rw->jenis_perubahan }} {{ $rw->nomor_sk ? "({$rw->nomor_sk})" : '' }}</div>
                                </div>
                                <span class="text-gray-500 shrink-0">{{ $rw->tanggal_efektif->translatedFormat('d M Y') }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.app>
