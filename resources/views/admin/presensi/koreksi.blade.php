<x-layouts.app title="Koreksi & Input Presensi SDM" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Koreksi Presensi']]">
    <div x-data="{
        form: {
            pegawai_id: '{{ old('pegawai_id', $pegawais->first()?->id) }}',
            tanggal: '{{ old('tanggal', $tanggal ?: date('Y-m-d')) }}',
            status: '{{ old('status', 'hadir') }}',
            jam_masuk: '{{ old('jam_masuk', '08:00') }}',
            jam_keluar: '{{ old('jam_keluar', '16:30') }}',
            menit_terlambat: '{{ old('menit_terlambat', 0) }}',
            keterangan: '{{ old('keterangan', '') }}'
        },
        fillEdit(item) {
            this.form = { ...item };
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }">
        <div class="mb-5">
            <h1 class="text-xl font-bold text-[#1F082E]">Koreksi & Input Manual Presensi (LPSDM)</h1>
            <p class="text-xs text-gray-500 mt-1">Gunakan halaman ini untuk melengkapi absen keluar yang terlewat atau mengoreksi status kehadiran pegawai. Setiap perubahan tercatat di Audit Log.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Form Input / Koreksi -->
            <x-card title="Formulir Koreksi Presensi" class="lg:col-span-1">
                <form action="{{ route('admin.presensi.koreksi.store') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Pegawai *</label>
                        <select name="pegawai_id" x-model="form.pegawai_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            @foreach($pegawais as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_bergelar }} ({{ $p->nip }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Tanggal *</label>
                            <input type="date" name="tanggal" x-model="form.tanggal" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Status *</label>
                            <select name="status" x-model="form.status" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                <option value="hadir">Hadir</option>
                                <option value="terlambat">Terlambat</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpa">Alpa</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jam Masuk</label>
                            <input type="time" name="jam_masuk" x-model="form.jam_masuk" class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jam Keluar</label>
                            <input type="time" name="jam_keluar" x-model="form.jam_keluar" class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Telat (Mnt)</label>
                            <input type="number" min="0" name="menit_terlambat" x-model="form.menit_terlambat" class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Alasan Koreksi *</label>
                        <textarea name="keterangan" x-model="form.keterangan" rows="3" required placeholder="Contoh: Lupa absen keluar / tugas dinas luar kampus"
                                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm"></textarea>
                        @error('keterangan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold py-2.5 text-sm cursor-pointer">
                        Simpan Koreksi Presensi
                    </button>
                </form>
            </x-card>

            <!-- Daftar Log Presensi -->
            <div class="lg:col-span-2 space-y-4">
                <x-card>
                    <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                        <input type="date" name="tanggal" value="{{ $tanggal }}" class="rounded-xl border border-gray-300 px-3 py-2 text-xs">
                        <select name="status" class="rounded-xl border border-gray-300 px-3 py-2 text-xs">
                            <option value="">Semua Status</option>
                            <option value="lupa_keluar" @selected($statusFilter === 'lupa_keluar')>Belum Absen Keluar</option>
                            <option value="hadir" @selected($statusFilter === 'hadir')>Hadir</option>
                            <option value="terlambat" @selected($statusFilter === 'terlambat')>Terlambat</option>
                            <option value="izin" @selected($statusFilter === 'izin')>Izin</option>
                            <option value="sakit" @selected($statusFilter === 'sakit')>Sakit</option>
                            <option value="alpa" @selected($statusFilter === 'alpa')>Alpa</option>
                        </select>
                        <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIP / Nama..." class="rounded-xl border border-gray-300 px-3 py-2 text-xs">
                        <button type="submit" class="rounded-xl bg-[#29093C] text-white font-bold px-4 py-2 text-xs cursor-pointer">Saring Data</button>
                    </form>
                </x-card>

                <x-card title="Catatan Presensi ({{ $logs->total() }})">
                    @if($logs->isEmpty())
                        <x-empty-state title="Tidak Ada Catatan Presensi" description="Belum ada catatan presensi pada filter yang dipilih. Anda dapat menambahkan presensi manual lewat formulir di kiri." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#FAF7FC]">
                                        <th class="py-2.5 px-3">Pegawai</th>
                                        <th class="py-2.5 px-3">Tanggal</th>
                                        <th class="py-2.5 px-3">Masuk / Keluar</th>
                                        <th class="py-2.5 px-3">Status</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($logs as $log)
                                        <tr class="hover:bg-gray-50">
                                            <td class="py-2.5 px-3">
                                                <div class="font-semibold text-[#1F082E]">{{ $log->pegawai->nama_bergelar }}</div>
                                                <div class="text-gray-500">{{ $log->pegawai->unitKerja?->nama }}</div>
                                            </td>
                                            <td class="py-2.5 px-3 whitespace-nowrap">{{ $log->tanggal->format('d/m/Y') }}</td>
                                            <td class="py-2.5 px-3 font-mono">
                                                {{ $log->jam_masuk?->format('H:i') ?? '-' }} / {{ $log->jam_keluar?->format('H:i') ?? '-' }}
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <x-badge :type="$log->status">{{ strtoupper($log->status) }}</x-badge>
                                                    @if($log->status_pulang === 'pulang_cepat')
                                                        <x-badge type="pulang_cepat">PC (-{{ $log->menit_pulang_cepat }}m)</x-badge>
                                                    @elseif($log->status_pulang === 'lembur')
                                                        <x-badge type="lembur">LBR (+{{ $log->menit_lembur }}m)</x-badge>
                                                    @endif
                                                </div>
                                                @if($log->catatan_pulang)
                                                    <p class="text-[11px] text-gray-500 mt-0.5">{{ $log->catatan_pulang }}</p>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-right">
                                                <button type="button"
                                                        @click="fillEdit({{ json_encode([
                                                            'pegawai_id' => (string) $log->pegawai_id,
                                                            'tanggal' => $log->tanggal->format('Y-m-d'),
                                                            'status' => $log->status,
                                                            'jam_masuk' => $log->jam_masuk?->format('H:i') ?? '',
                                                            'jam_keluar' => $log->jam_keluar?->format('H:i') ?? '',
                                                            'menit_terlambat' => $log->menit_terlambat,
                                                            'keterangan' => '',
                                                        ]) }})"
                                                        class="px-2.5 py-1 rounded-lg bg-[#FAF7FC] hover:bg-[#43125F] hover:text-white text-[#1F082E] font-semibold cursor-pointer">
                                                    Koreksi
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $logs->links() }}</div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
