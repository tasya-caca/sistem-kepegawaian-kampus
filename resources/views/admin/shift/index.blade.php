<x-layouts.app title="Jadwal Shift Keamanan (Satpam)" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Jadwal Shift']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Jadwal Shift Petugas Keamanan (Satpam BAU)</h1>
        <p class="text-xs text-gray-500 mt-1">Atur penjadwalan shift pagi, siang, dan malam di pos keamanan kampus Bendan Duwur.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <x-card title="Atur Shift Harian">
            <form action="{{ route('admin.shift.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Petugas Keamanan *</label>
                    <select name="pegawai_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($satpams as $st)
                            <option value="{{ $st->id }}">{{ $st->nama_bergelar }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tanggal *</label>
                    <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Shift *</label>
                    <select name="shift" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="pagi">Pagi (06:00 - 14:00)</option>
                        <option value="siang">Siang (14:00 - 22:00)</option>
                        <option value="malam">Malam (22:00 - 06:00)</option>
                        <option value="libur">Libur</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Lokasi Pos</label>
                    <input type="text" name="lokasi_pos" value="Gerbang Utama Bendan Duwur" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold py-2.5 text-sm cursor-pointer">
                    Simpan Shift
                </button>
            </form>
        </x-card>

        <x-card title="Daftar Jadwal Shift" class="lg:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Petugas</th>
                            <th class="py-3 px-4">Shift & Jam</th>
                            <th class="py-3 px-4">Lokasi Pos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($shifts as $sh)
                            <tr>
                                <td class="py-2.5 px-4 font-semibold">{{ $sh->tanggal->translatedFormat('D, d M Y') }}</td>
                                <td class="py-2.5 px-4">{{ $sh->pegawai->nama_bergelar }}</td>
                                <td class="py-2.5 px-4">
                                    <x-badge :type="$sh->shift === 'libur' ? 'neutral' : 'unika'">{{ strtoupper($sh->shift) }}</x-badge>
                                    @if($sh->jam_mulai) <span class="ml-1 text-gray-500">{{ $sh->jam_mulai }} - {{ $sh->jam_selesai }}</span> @endif
                                </td>
                                <td class="py-2.5 px-4 text-gray-600">{{ $sh->lokasi_pos }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $shifts->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
