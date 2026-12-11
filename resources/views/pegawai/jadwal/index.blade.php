<x-layouts.app title="Jadwal & Catatan" :breadcrumbs="[['label' => 'Jadwal & Catatan']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1F082E]">Jadwal & Catatan Pribadi</h1>
        <p class="text-xs text-gray-500 mt-1">Catat kegiatan dosen dan dapatkan pengingat melalui notifikasi aplikasi saat jadwal dimulai.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-1">
            <x-card title="Tambah Jadwal">
                <form action="{{ route('jadwal.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="judul" class="block text-xs font-semibold mb-1">Nama kegiatan *</label>
                        <input id="judul" type="text" name="judul" value="{{ old('judul') }}" required maxlength="150"
                               placeholder="Contoh: Rapat program studi"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                        @error('judul') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="waktu_mulai" class="block text-xs font-semibold mb-1">Tanggal dan waktu *</label>
                        <input id="waktu_mulai" type="datetime-local" name="waktu_mulai" value="{{ old('waktu_mulai') }}"
                               min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" required
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                        @error('waktu_mulai') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-[11px] text-gray-500">Waktu mengikuti zona waktu Asia/Jakarta.</p>
                    </div>

                    <div>
                        <label for="catatan" class="block text-xs font-semibold mb-1">Catatan (opsional)</label>
                        <textarea id="catatan" name="catatan" rows="4" maxlength="2000"
                                  placeholder="Agenda, hal yang perlu disiapkan, atau catatan pribadi..."
                                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">{{ old('catatan') }}</textarea>
                        @error('catatan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold py-2.5 text-sm cursor-pointer">
                        Simpan Jadwal
                    </button>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-2 space-y-5">
            <x-card title="Jadwal Mendatang">
                @if($jadwalMendatang->isEmpty())
                    <x-empty-state title="Belum Ada Jadwal Mendatang" description="Jadwal yang Anda tambahkan akan tampil di sini." />
                @else
                    <div class="space-y-3">
                        @foreach($jadwalMendatang as $jadwal)
                            <div class="rounded-xl border border-gray-200 p-4">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                                    <div class="min-w-0">
                                        <h2 class="font-semibold text-sm text-[#1F082E]">{{ $jadwal->judul }}</h2>
                                        <p class="text-xs text-[#43125F] mt-1">{{ $jadwal->waktu_mulai->translatedFormat('l, d F Y H:i') }} WIB</p>
                                        @if($jadwal->catatan)
                                            <p class="text-xs text-gray-600 mt-2 whitespace-pre-line">{{ $jadwal->catatan }}</p>
                                        @endif
                                    </div>
                                    <x-badge type="info">Pengingat aktif</x-badge>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-gray-100">
                                    <details class="text-xs">
                                        <summary class="cursor-pointer rounded-lg bg-[#FAF7FC] px-3 py-1.5 font-semibold text-[#43125F]">Ubah</summary>
                                        <form action="{{ route('jadwal.update', $jadwal) }}" method="POST" class="mt-3 space-y-3 rounded-xl bg-[#FAF7FC] p-3">
                                            @csrf
                                            @method('PUT')
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">Nama kegiatan</label>
                                                <input type="text" name="judul" value="{{ old('judul', $jadwal->judul) }}" required maxlength="150"
                                                       class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">Tanggal dan waktu</label>
                                                <input type="datetime-local" name="waktu_mulai" value="{{ old('waktu_mulai', $jadwal->waktu_mulai->format('Y-m-d\TH:i')) }}"
                                                       min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" required
                                                       class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">Catatan</label>
                                                <textarea name="catatan" rows="3" maxlength="2000"
                                                          class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('catatan', $jadwal->catatan) }}</textarea>
                                            </div>
                                            <button type="submit" class="rounded-lg bg-[#43125F] px-3 py-1.5 font-semibold text-white">Simpan Perubahan</button>
                                        </form>
                                    </details>

                                    <form action="{{ route('jadwal.destroy', $jadwal) }}" method="POST" onsubmit="return confirm('Hapus jadwal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            @if($jadwalLalu->isNotEmpty())
                <x-card title="Jadwal Sebelumnya">
                    <div class="space-y-3">
                        @foreach($jadwalLalu as $jadwal)
                            <div class="rounded-xl border border-gray-100 bg-[#FAF7FC] p-3">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <div class="font-semibold text-sm text-gray-700">{{ $jadwal->judul }}</div>
                                    <div class="text-xs text-gray-500">{{ $jadwal->waktu_mulai->translatedFormat('d M Y H:i') }} WIB</div>
                                </div>
                                @if($jadwal->catatan)
                                    <p class="text-xs text-gray-500 mt-1 whitespace-pre-line">{{ $jadwal->catatan }}</p>
                                @endif
                                <div class="mt-2">
                                    <x-badge :type="$jadwal->diingatkan_pada ? 'sukses' : 'warning'">
                                        {{ $jadwal->diingatkan_pada ? 'Pengingat dikirim' : 'Menunggu pengingat' }}
                                    </x-badge>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.app>
