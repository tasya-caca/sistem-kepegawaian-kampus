<x-layouts.app title="Master Komponen Gaji" :breadcrumbs="[['label' => 'Admin Payroll (BAK)'], ['label' => 'Komponen Gaji']]">
    <div x-data="{ openAdd: false }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-[#1A1A1A]">Master Komponen Gaji & Tunjangan</h1>
                <p class="text-xs text-gray-500 mt-1">Atur tarif gaji pokok per golongan, tunjangan kehadiran harian, honor SKS dosen, dan potongan (tidak di-hardcode).</p>
            </div>
            <button type="button" @click="$refs.modalAdd.showModal()"
                    class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2.5 text-sm cursor-pointer">
                + Tambah Komponen
            </button>
        </div>

        <x-card title="Daftar Komponen Aktif & Nonaktif ({{ $komponens->count() }})">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Kode & Nama Komponen</th>
                            <th class="py-3 px-4">Jenis / Kategori</th>
                            <th class="py-3 px-4">Kriteria (Gol/Status)</th>
                            <th class="py-3 px-4">Nominal & Satuan</th>
                            <th class="py-3 px-4">Aktif</th>
                            <th class="py-3 px-4 text-right">Simpan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($komponens as $k)
                            @php($formId = 'form-komp-' . $k->id)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="font-mono text-xs text-gray-400">{{ $k->kode }}</div>
                                    <input type="text" form="{{ $formId }}" name="nama" value="{{ $k->nama }}" class="mt-0.5 w-full rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-semibold">
                                </td>
                                <td class="py-3 px-4">
                                    <x-badge :type="$k->jenis === 'pendapatan' ? 'disetujui' : 'danger'">{{ ucfirst($k->jenis) }}</x-badge>
                                    <div class="text-[11px] text-gray-500 mt-1">{{ str_replace('_', ' ', $k->kategori) }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs text-gray-600">
                                    {{ $k->golongan ? 'Gol: ' . $k->golongan : '' }}
                                    {{ $k->status_kepegawaian ? 'Status: ' . $k->status_kepegawaian : '' }}
                                    {{ !$k->golongan && !$k->status_kepegawaian ? 'Berlaku Umum' : '' }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" form="{{ $formId }}" step="0.01" name="nominal" value="{{ $k->nominal }}" class="w-32 rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-semibold">
                                        <select form="{{ $formId }}" name="satuan" class="rounded-lg border border-gray-200 px-2 py-1 text-xs">
                                            @foreach(['tetap', 'per_hari', 'per_sks', 'per_kejadian', 'persen'] as $sat)
                                                <option value="{{ $sat }}" @selected($k->satuan === $sat)>{{ str_replace('_', ' ', $sat) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <input type="checkbox" form="{{ $formId }}" name="is_aktif" value="1" @checked($k->is_aktif)>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <form id="{{ $formId }}" action="{{ route('payroll.komponen.update', $k->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="rounded-lg bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-3 py-1.5 text-xs cursor-pointer">
                                            Perbarui
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <dialog x-ref="modalAdd" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-black/50 m-auto">
            <form action="{{ route('payroll.komponen.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold">Tambah Komponen Gaji Baru</h3>
                    <button type="button" @click="$refs.modalAdd.close()" class="text-gray-400 hover:text-black text-xl">&times;</button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kode *</label>
                        <input type="text" name="kode" required placeholder="Contoh: TJ-TRANS" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jenis *</label>
                        <select name="jenis" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="pendapatan">Pendapatan</option>
                            <option value="potongan">Potongan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Komponen *</label>
                    <input type="text" name="nama" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kategori *</label>
                        <select name="kategori" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="tunjangan_lain">Tunjangan Lain</option>
                            <option value="gaji_pokok">Gaji Pokok</option>
                            <option value="tunjangan_jabatan">Tunjangan Jabatan</option>
                            <option value="tunjangan_presensi">Tunjangan Presensi</option>
                            <option value="honor_sks">Honor SKS</option>
                            <option value="potongan_lain">Potongan Lain</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Satuan *</label>
                        <select name="satuan" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="tetap">Tetap</option>
                            <option value="per_hari">Per Hari Hadir</option>
                            <option value="per_sks">Per SKS</option>
                            <option value="per_kejadian">Per Kejadian</option>
                            <option value="persen">Persen (%)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nominal *</label>
                        <input type="number" step="0.01" name="nominal" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Golongan (Opsional)</label>
                        <input type="text" name="golongan" placeholder="Contoh: III/c" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$refs.modalAdd.close()" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-5 py-2 text-xs cursor-pointer">Simpan</button>
                </div>
            </form>
        </dialog>
    </div>
</x-layouts.app>
