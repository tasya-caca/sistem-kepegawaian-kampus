<x-layouts.app title="Struktur Organisasi" :breadcrumbs="[['label' => 'Struktur Organisasi']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Struktur Organisasi</h1>
        <p class="text-xs text-gray-500 mt-1">Posisi Anda dalam hierarki unit kerja Universitas Katolik Soegijapranata.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <x-card title="Jalur Hierarki Unit Kerja">
            <div class="space-y-2">
                @foreach($jalurUnit as $idx => $u)
                    <div class="flex items-center gap-2 rounded-xl px-3 py-2.5 {{ $loop->last ? 'bg-[#FFD500] text-[#1A1A1A] font-bold' : 'bg-[#F5F6F8] text-gray-700' }}"
                         style="margin-left: {{ $idx * 12 }}px">
                        <span class="text-xs font-mono opacity-75">{{ $u->kode }}</span>
                        <span class="text-xs">{{ $u->nama }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 pt-4 border-t border-gray-100">
                <div class="text-xs font-semibold text-gray-500 mb-2">Jabatan Aktif</div>
                <div class="space-y-1.5">
                    @foreach($pegawai->jabatans as $j)
                        <div class="flex justify-between items-center text-xs bg-[#F5F6F8] px-3 py-2 rounded-xl">
                            <span class="font-semibold">{{ $j->nama }}</span>
                            <x-badge :type="$j->pivot->is_utama ? 'unika' : 'neutral'">{{ $j->pivot->is_utama ? 'Utama' : 'Rangkap' }}</x-badge>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-card>

        <x-card title="Atasan Langsung & Bawahan">
            <div class="mb-5">
                <div class="text-xs font-semibold text-gray-500 mb-2">Atasan Langsung</div>
                @if($pegawai->atasan)
                    @php
                        $atasanUrl = auth()->user()->can('viewFull', $pegawai->atasan)
                            ? route('pegawai.kartu', $pegawai->atasan->id)
                            : route('pegawai.publik', $pegawai->atasan->id);
                    @endphp
                    <a href="{{ $atasanUrl }}" class="block rounded-xl border border-gray-200 p-3.5 hover:bg-amber-50">
                        <div class="flex items-center gap-3">
                            <x-avatar :pegawai="$pegawai->atasan" size="sm" :sub="$pegawai->atasan->ringkasan_jabatan" />
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-[#1A1A1A] truncate">{{ $pegawai->atasan->nama_bergelar }}</div>
                                <div class="text-xs text-gray-500 mt-0.5 truncate">{{ $pegawai->atasan->ringkasan_jabatan }}</div>
                            </div>
                        </div>
                    </a>
                @else
                    <div class="text-xs text-gray-500 rounded-xl bg-[#F5F6F8] p-3">Langsung di bawah Pimpinan / Yayasan Sandjojo</div>
                @endif
            </div>

            <div>
                <div class="text-xs font-semibold text-gray-500 mb-2">Bawahan Langsung ({{ $pegawai->bawahan->count() }})</div>
                @forelse($pegawai->bawahan as $b)
                    @php
                        $bawahanUrl = auth()->user()->can('viewFull', $b)
                            ? route('pegawai.kartu', $b->id)
                            : route('pegawai.publik', $b->id);
                    @endphp
                    <a href="{{ $bawahanUrl }}" class="block rounded-xl bg-[#F5F6F8] hover:bg-amber-50 p-3 mb-2 text-xs">
                        <div class="flex items-center gap-2.5">
                            <x-avatar :pegawai="$b" size="sm" :sub="$b->ringkasan_jabatan" />
                            <div class="min-w-0">
                                <div class="font-semibold text-[#1A1A1A] truncate">{{ $b->nama_bergelar }}</div>
                                <div class="text-gray-500 truncate">{{ $b->ringkasan_jabatan }}</div>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-gray-400">Tidak memiliki bawahan langsung.</p>
                @endforelse
            </div>
        </x-card>

        <x-card title="Rekan Satu Unit ({{ $rekanUnit->count() }})">
            @if($rekanUnit->isEmpty())
                <x-empty-state title="Belum Ada Rekan" description="Belum ada pegawai lain di unit ini." />
            @else
                <div class="space-y-2 max-h-80 overflow-y-auto">
                    @foreach($rekanUnit as $r)
                        @php
                            $rekanUrl = auth()->user()->can('viewFull', $r)
                                ? route('pegawai.kartu', $r->id)
                                : route('pegawai.publik', $r->id);
                        @endphp
                        <a href="{{ $rekanUrl }}" class="block rounded-xl bg-[#F5F6F8] hover:bg-amber-50 p-3 text-xs">
                            <div class="flex items-center gap-2.5">
                                <x-avatar :pegawai="$r" size="sm" :sub="$r->ringkasan_jabatan" />
                                <div class="min-w-0">
                                    <div class="font-semibold text-[#1A1A1A] truncate">{{ $r->nama_bergelar }}</div>
                                    <div class="text-gray-500 truncate">{{ $r->ringkasan_jabatan }}</div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
