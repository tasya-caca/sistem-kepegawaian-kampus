<x-layouts.app title="Master Jabatan" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Master Jabatan']]">
    <div x-data="{
        editMode: false,
        formAction: '{{ route('admin.jabatan.store') }}',
        form: { id: '', kode: '', nama: '', jenis: 'fungsional', golongan: 'III/b', tunjangan_default: 1000000, level: 4, is_pimpinan: false, is_atasan: false },
        openCreate() {
            this.editMode = false;
            this.formAction = '{{ route('admin.jabatan.store') }}';
            this.form = { id: '', kode: '', nama: '', jenis: 'fungsional', golongan: 'III/b', tunjangan_default: 1000000, level: 4, is_pimpinan: false, is_atasan: false };
            this.$refs.modalJabatan.showModal();
        },
        openEdit(data) {
            this.editMode = true;
            this.formAction = `{{ url('admin/jabatan') }}/${data.id}`;
            this.form = { ...data, is_pimpinan: !!data.is_pimpinan, is_atasan: !!data.is_atasan };
            this.$refs.modalJabatan.showModal();
        }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-[#1A1A1A]">Master Jabatan Struktural & Fungsional</h1>
                <p class="text-xs text-gray-500 mt-1">Mengatur jabatan struktural (Rektor, Dekan, Kaprodi, Kabiro) dan fungsional (Asisten Ahli - Guru Besar, Tendik).</p>
            </div>
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center justify-center rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2.5 text-sm cursor-pointer">
                + Tambah Jabatan
            </button>
        </div>

        <x-card title="Daftar Jabatan ({{ $jabatans->count() }})">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Kode & Nama Jabatan</th>
                            <th class="py-3 px-4">Jenis</th>
                            <th class="py-3 px-4">Golongan</th>
                            <th class="py-3 px-4">Tunjangan Default</th>
                            <th class="py-3 px-4">Pemangku</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($jabatans as $j)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-[#1A1A1A]">{{ $j->nama }}</div>
                                    <div class="font-mono text-xs text-gray-500">{{ $j->kode }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <x-badge :type="$j->jenis === 'struktural' ? 'unika' : 'info'">{{ ucfirst($j->jenis) }}</x-badge>
                                </td>
                                <td class="py-3 px-4 text-xs">{{ $j->golongan ?? '-' }}</td>
                                <td class="py-3 px-4 font-medium">Rp {{ number_format($j->tunjangan_default, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-xs">{{ $j->pegawais_count }} orang</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                    <button type="button" @click="openEdit({{ json_encode($j) }})" class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-semibold cursor-pointer">Ubah</button>
                                    @if($j->pegawais_count === 0)
                                        <form action="{{ route('admin.jabatan.destroy', $j->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus jabatan {{ $j->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <dialog x-ref="modalJabatan" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-black/50 m-auto">
            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold" x-text="editMode ? 'Ubah Jabatan' : 'Tambah Jabatan'"></h3>
                    <button type="button" @click="$refs.modalJabatan.close()" class="text-gray-400 hover:text-black text-xl">&times;</button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kode *</label>
                        <input type="text" name="kode" x-model="form.kode" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jenis *</label>
                        <select name="jenis" x-model="form.jenis" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="struktural">Struktural</option>
                            <option value="fungsional">Fungsional</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Jabatan *</label>
                    <input type="text" name="nama" x-model="form.nama" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Golongan</label>
                        <input type="text" name="golongan" x-model="form.golongan" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tunjangan (Rp) *</label>
                        <input type="number" name="tunjangan_default" x-model="form.tunjangan_default" required min="0" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Level (1-10)</label>
                        <input type="number" name="level" x-model="form.level" required min="1" max="10" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex gap-5 text-xs">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_pimpinan" value="1" x-model="form.is_pimpinan"> Pimpinan Eksekutif</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_atasan" value="1" x-model="form.is_atasan"> Atasan Penyetuju Cuti</label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$refs.modalJabatan.close()" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-5 py-2 text-xs cursor-pointer">Simpan</button>
                </div>
            </form>
        </dialog>
    </div>
</x-layouts.app>
