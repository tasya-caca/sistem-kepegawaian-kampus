<x-layouts.app title="Pengajuan Cuti & Izin" :breadcrumbs="[['label' => 'Cuti & Izin']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1F082E]">Pengajuan Cuti, Izin & Sakit</h1>
        <p class="text-xs text-gray-500 mt-1">Ajukan permohonan cuti secara daring. Hari akhir pekan & tanggal merah otomatis tidak dihitung dalam pemotongan kuota.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-stat-card label="Sisa Kuota Cuti Tahunan" :value="$sisaKuota . ' Hari'" sub="Dari total {{ $kuotaTahunan }} hari/tahun" :accent="true" />
        <x-stat-card label="Cuti Terpakai ({{ now()->year }})" :value="$cutiTerpakai . ' Hari'" sub="Cuti disetujui pemotong kuota" />
        <x-stat-card label="Atasan Penyetuju" :value="$pegawai->atasan?->nama_lengkap ?? 'Admin SDM'" :sub="$pegawai->atasan?->ringkasan_jabatan ?? 'LPSDM'" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Form Pengajuan -->
        <div class="lg:col-span-1">
            <x-card title="Formulir Pengajuan Baru">
                <form action="{{ route('cuti.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jenis Cuti / Izin *</label>
                        <select name="jenis_cuti_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            @foreach($jenisCutis as $jc)
                                <option value="{{ $jc->id }}" @selected(old('jenis_cuti_id') == $jc->id)>
                                    {{ $jc->nama }} {{ $jc->perlu_lampiran ? '(Wajib Lampiran)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_cuti_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @php($hariIni = now()->format('Y-m-d'))
                    <div class="grid grid-cols-2 gap-3"
                         x-data="{
                             tanggalMulai: @js(old('tanggal_mulai', $hariIni)),
                             tanggalSelesai: @js(old('tanggal_selesai', $hariIni))
                         }">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Tanggal Mulai *</label>
                            <input type="date" name="tanggal_mulai"
                                   min="{{ $hariIni }}"
                                   x-model="tanggalMulai"
                                   @change="if (tanggalSelesai < tanggalMulai) tanggalSelesai = tanggalMulai"
                                   required
                                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            @error('tanggal_mulai') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Tanggal Selesai *</label>
                            <input type="date" name="tanggal_selesai"
                                   min="{{ $hariIni }}"
                                   :min="tanggalMulai || '{{ $hariIni }}'"
                                   x-model="tanggalSelesai"
                                   required
                                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            @error('tanggal_selesai') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Alasan Lengkap *</label>
                        <textarea name="alasan" rows="3" required placeholder="Jelaskan alasan pengajuan cuti/izin..."
                                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('alasan') }}</textarea>
                        @error('alasan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Dokumen Pendukung (PDF/JPG, maks. 2MB)</label>
                        <input type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-gray-600">
                        @error('lampiran') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold py-2.5 text-sm cursor-pointer">
                        Kirim Pengajuan
                    </button>
                </form>

                @if($hariLibur->isNotEmpty())
                    <div class="mt-5 pt-4 border-t border-gray-100">
                        <div class="text-xs font-bold text-[#1F082E] mb-2">Kalender Libur Terdaftar</div>
                        <div class="space-y-1 text-xs text-gray-600 max-h-36 overflow-y-auto">
                            @foreach($hariLibur as $hl)
                                <div class="flex justify-between">
                                    <span>{{ $hl->nama }}</span>
                                    <span class="font-mono text-gray-400">{{ $hl->tanggal->format('d/m/Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Tabel Riwayat -->
        <div class="lg:col-span-2">
            <x-card title="Riwayat Pengajuan Cuti Saya">
                @if($riwayatCuti->isEmpty())
                    <x-empty-state title="Belum Ada Pengajuan" description="Anda belum pernah mengajukan cuti atau izin." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                                    <th class="py-3 px-4">Jenis & Alasan</th>
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Durasi</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($riwayatCuti as $c)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-[#1F082E]">{{ $c->jenisCuti->nama }}</div>
                                            <div class="text-xs text-gray-500">{{ $c->alasan }}</div>
                                            @if($c->catatan_atasan)
                                                <div class="text-[11px] text-gray-600 mt-1">Catatan: <em>{{ $c->catatan_atasan }}</em></div>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-xs whitespace-nowrap">
                                            {{ $c->tanggal_mulai->format('d/m/Y') }} - {{ $c->tanggal_selesai->format('d/m/Y') }}
                                        </td>
                                        <td class="py-3 px-4 font-semibold text-xs">{{ $c->jumlah_hari }} hari</td>
                                        <td class="py-3 px-4"><x-badge :type="$c->status">{{ ucfirst($c->status) }}</x-badge></td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                            @if($c->lampiran_path)
                                                <a href="{{ asset('storage/' . $c->lampiran_path) }}" target="_blank" class="px-2 py-1 rounded bg-gray-100 text-xs font-semibold">Berkas</a>
                                            @endif
                                            @if($c->status === 'menunggu')
                                                <form action="{{ route('cuti.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan pengajuan cuti ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-700 text-xs font-semibold cursor-pointer">Batalkan</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $riwayatCuti->links() }}</div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
