<x-layouts.app title="Struktur Unit Kerja (Hierarki)" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Unit Kerja']]">
    <div x-data="{
        editMode: false,
        formAction: '{{ route('admin.unit-kerja.store') }}',
        form: { id: '', parent_id: '', kode: '', nama: '', tipe: 'prodi', jenjang: '', deskripsi: '', urutan: 0, is_aktif: true },
        openCreate() {
            this.editMode = false;
            this.formAction = '{{ route('admin.unit-kerja.store') }}';
            this.form = { id: '', parent_id: '', kode: '', nama: '', tipe: 'prodi', jenjang: '', deskripsi: '', urutan: 0, is_aktif: true };
            this.$refs.modalUnit.showModal();
        },
        openEdit(data) {
            this.editMode = true;
            this.formAction = `{{ url('admin/unit-kerja') }}/${data.id}`;
            this.form = { ...data, parent_id: data.parent_id || '', jenjang: data.jenjang || '', deskripsi: data.deskripsi || '' };
            this.$refs.modalUnit.showModal();
        }
    }" @edit-unit.window="openEdit($event.detail)">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-[#1A1A1A]">Hierarki Unit Kerja Universitas</h1>
                <p class="text-xs text-gray-500 mt-1">Struktur dinamis Rektorat, Biro, Lembaga, UPT, Fakultas, Program Studi, dan Tata Usaha.</p>
            </div>
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center justify-center rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2.5 text-sm cursor-pointer">
                + Tambah Unit Kerja
            </button>
        </div>

        <x-card title="Tampilan Tree Unit Kerja ({{ $allUnits->count() }} Unit)">
            @foreach($roots as $root)
                @include('admin.unit_kerja._tree_node', ['unit' => $root, 'level' => 0])
            @endforeach
        </x-card>

        <!-- Modal Form Unit Kerja -->
        <dialog x-ref="modalUnit" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-black/50 m-auto">
            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold text-[#1A1A1A]" x-text="editMode ? 'Ubah Unit Kerja' : 'Tambah Unit Kerja Baru'"></h3>
                    <button type="button" @click="$refs.modalUnit.close()" class="text-gray-400 hover:text-black text-xl">&times;</button>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kode Unit *</label>
                        <input type="text" name="kode" x-model="form.kode" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tipe Unit *</label>
                        <select name="tipe" x-model="form.tipe" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="rektorat">Rektorat</option>
                            <option value="biro">Biro</option>
                            <option value="lembaga">Lembaga</option>
                            <option value="upt">UPT / Layanan</option>
                            <option value="fakultas">Fakultas</option>
                            <option value="prodi">Program Studi</option>
                            <option value="bagian">Bagian / TU</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Unit Kerja *</label>
                    <input type="text" name="nama" x-model="form.nama" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Unit Induk (Parent)</label>
                        <select name="parent_id" x-model="form.parent_id" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="">-- Akar (Top Level) --</option>
                            @foreach($allUnits as $u)
                                <option value="{{ $u->id }}">{{ $u->nama }} ({{ $u->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jenjang (Khusus Prodi)</label>
                        <select name="jenjang" x-model="form.jenjang" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="">-- Bukan Prodi --</option>
                            <option value="S1">S1</option>
                            <option value="S2">S2</option>
                            <option value="Profesi">Profesi</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Deskripsi</label>
                    <textarea name="deskripsi" x-model="form.deskripsi" rows="2" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$refs.modalUnit.close()" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-5 py-2 text-xs cursor-pointer">Simpan</button>
                </div>
            </form>
        </dialog>
    </div>
</x-layouts.app>
