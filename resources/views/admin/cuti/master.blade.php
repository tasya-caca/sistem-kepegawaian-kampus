<x-layouts.app title="Manajemen Jenis Cuti & Kalender Libur" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Manajemen Cuti']]">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <x-card title="Master Jenis Cuti & Kuota Tahunan">
            <div class="space-y-4">
                @foreach($jenisCutis as $jc)
                    <form action="{{ route('admin.cuti.jenis.update', $jc->id) }}" method="POST" class="rounded-xl border border-gray-200 p-4 space-y-3 bg-[#F5F6F8]">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="block text-[11px] font-semibold mb-1">Nama Jenis ({{ $jc->kode }})</label>
                                <input type="text" name="nama" value="{{ $jc->nama }}" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Kuota/Thn</label>
                                <input type="number" name="kuota_tahunan" value="{{ $jc->kuota_tahunan }}" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex gap-4">
                                <label class="flex items-center gap-1.5"><input type="checkbox" name="potong_kuota" value="1" @checked($jc->potong_kuota)> Potong Kuota</label>
                                <label class="flex items-center gap-1.5"><input type="checkbox" name="perlu_lampiran" value="1" @checked($jc->perlu_lampiran)> Wajib Lampiran</label>
                            </div>
                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#FFD500] text-[#1A1A1A] font-bold cursor-pointer">Simpan</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </x-card>

        <x-card title="Kalender Libur Nasional & Kampus">
            <form action="{{ route('admin.cuti.libur.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-4 pb-4 border-b border-gray-100">
                @csrf
                <input type="date" name="tanggal" required class="rounded-xl border border-gray-300 px-3 py-2 text-xs">
                <input type="text" name="nama" placeholder="Keterangan libur..." required class="rounded-xl border border-gray-300 px-3 py-2 text-xs">
                <div class="flex gap-1.5">
                    <select name="jenis" class="flex-1 rounded-xl border border-gray-300 px-2 py-2 text-xs">
                        <option value="nasional">Nasional</option>
                        <option value="kampus">Kampus</option>
                        <option value="cuti_bersama">Cuti Bersama</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-[#FFD500] text-[#1A1A1A] font-bold px-3 py-2 text-xs cursor-pointer">+</button>
                </div>
            </form>

            <div class="space-y-2">
                @foreach($liburs as $l)
                    <div class="flex items-center justify-between rounded-xl bg-[#F5F6F8] px-3 py-2 text-xs">
                        <div>
                            <div class="font-semibold text-[#1A1A1A]">{{ $l->nama }}</div>
                            <div class="text-gray-500">{{ $l->tanggal->translatedFormat('l, d M Y') }} &middot; {{ ucfirst(str_replace('_', ' ', $l->jenis)) }}</div>
                        </div>
                        <form action="{{ route('admin.cuti.libur.destroy', $l->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 font-semibold hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
</x-layouts.app>
