<x-layouts.app title="Profil Publik — {{ $pegawai->nama_lengkap }}"
    :breadcrumbs="[['label' => 'Direktori Pegawai', 'url' => route('pencarian.index')], ['label' => 'Profil Publik']]">

    <!-- Header Profil Publik -->
    <div class="bg-[#1A1A1A] text-white rounded-2xl p-6 mb-5 border-b-4 border-[#FFD500] shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <x-avatar :pegawai="$pegawai" size="xl" :border="true" :sub="$pegawai->unitKerja?->nama ?? 'Unika Soegijapranata'" />
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <x-badge type="unika">{{ strtoupper($pegawai->tipe_pegawai) }}</x-badge>
                        <x-badge type="info">Profil Publik Direktori</x-badge>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold">{{ $pegawai->nama_bergelar }}</h1>
                    <p class="text-xs text-gray-300 mt-1">
                        {{ $pegawai->unitKerja?->nama ?? 'Universitas Katolik Soegijapranata' }} &middot;
                        {{ $pegawai->ringkasan_jabatan }}
                    </p>
                </div>
            </div>

            @if($bolehLihatLengkap)
                <a href="{{ route('pegawai.kartu', $pegawai->id) }}"
                   class="inline-flex items-center justify-center rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2 text-xs shrink-0">
                    Buka Kartu Profil Lengkap
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Informasi Publik Direktori -->
        <div class="space-y-5 lg:col-span-2">
            <x-card title="Informasi Direktori Pegawai">
                <div class="space-y-4 text-sm">
                    <div>
                        <div class="text-xs text-gray-500 mb-1.5">Hierarki Unit Kerja</div>
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            @foreach($jalurUnit as $idx => $u)
                                @if($idx > 0) <span class="text-gray-400">&rsaquo;</span> @endif
                                <span class="px-2.5 py-1 rounded-lg bg-[#F5F6F8] font-medium text-[#1A1A1A]">{{ $u->nama }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-500 mb-1.5">Jabatan Struktural & Fungsional</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @forelse($pegawai->jabatans as $jab)
                                <div class="flex items-center justify-between rounded-xl bg-[#F5F6F8] px-3 py-2.5">
                                    <div>
                                        <div class="font-semibold text-xs text-[#1A1A1A]">{{ $jab->nama }}</div>
                                        <div class="text-[11px] text-gray-500 capitalize">{{ $jab->jenis }}</div>
                                    </div>
                                    @if($jab->pivot->is_utama)
                                        <x-badge type="unika">Utama</x-badge>
                                    @else
                                        <x-badge type="neutral">Rangkap</x-badge>
                                    @endif
                                </div>
                            @empty
                                <span class="text-xs text-gray-500">Belum ada jabatan tercatat</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-100">
                        <div class="text-xs text-gray-500 mb-1">Kontak Kampus</div>
                        <div class="text-xs text-[#1A1A1A] font-medium">
                            Email Institusi: {{ $pegawai->email_institusi ?? '-' }}
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Batasan Akses Informasi">
                <div class="rounded-xl bg-[#F5F6F8] border border-gray-200 p-4 text-xs text-gray-600 flex items-center gap-3">
                    <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Anda sedang melihat versi <strong>Profil Publik Direktori</strong>. Data kepegawaian rinci (NIP/NIDN, presensi, status kontrak, kontak pribadi, dan rincian gaji) disembunyikan sesuai hak akses peran Anda.</span>
                </div>
            </x-card>
        </div>

        <!-- Kolom Kanan: Atasan Langsung -->
        <div class="lg:col-span-1">
            <x-card title="Atasan Langsung">
                @if($pegawai->atasan)
                    @php
                        $atasanUrl = auth()->user()->can('viewFull', $pegawai->atasan)
                            ? route('pegawai.kartu', $pegawai->atasan->id)
                            : route('pegawai.publik', $pegawai->atasan->id);
                    @endphp
                    <a href="{{ $atasanUrl }}"
                       class="block rounded-xl border border-gray-200 p-3.5 hover:bg-amber-50">
                        <div class="flex items-center gap-3">
                            <x-avatar :pegawai="$pegawai->atasan" size="md" :sub="$pegawai->atasan->ringkasan_jabatan" />
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-[#1A1A1A] truncate">{{ $pegawai->atasan->nama_bergelar }}</div>
                                <div class="text-[11px] text-gray-500 truncate">{{ $pegawai->atasan->ringkasan_jabatan }}</div>
                            </div>
                        </div>
                    </a>
                @else
                    <div class="text-xs text-gray-500 rounded-xl bg-[#F5F6F8] p-3.5">
                        Pimpinan Tertinggi / Langsung Yayasan Sandjojo
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
