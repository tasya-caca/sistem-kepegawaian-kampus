<x-layouts.app title="Slip Gaji Saya" :breadcrumbs="[['label' => 'Slip Gaji Saya']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Daftar Slip Gaji Saya</h1>
        <p class="text-xs text-gray-500 mt-1">Slip gaji resmi yang telah dirilis oleh Biro Administrasi Keuangan (BAK) Unika Soegijapranata.</p>
    </div>

    <x-card title="Riwayat Slip Gaji">
        @if($slips->isEmpty())
            <x-empty-state title="Belum Ada Slip Gaji Dirilis" description="Slip gaji akan muncul di sini setelah Admin Payroll merilis penggajian periode berjalan." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Periode</th>
                            <th class="py-3 px-4">Jabatan / Unit</th>
                            <th class="py-3 px-4">Kehadiran / SKS</th>
                            <th class="py-3 px-4">Total Diterima</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($slips as $s)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4 font-bold text-[#1A1A1A]">{{ $s->penggajian->periode_label }}</td>
                                <td class="py-3 px-4 text-xs text-gray-600">
                                    <div>{{ $s->jabatan_snapshot }}</div>
                                    <div>{{ $s->unit_snapshot }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    {{ $s->hari_hadir }} hari hadir
                                    @if($s->tipe_pegawai_snapshot === 'dosen') &middot; {{ $s->total_sks }} SKS @endif
                                </td>
                                <td class="py-3 px-4 font-bold text-emerald-700">Rp {{ number_format($s->total_diterima, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('slip-gaji.show', $s->id) }}" class="px-3 py-1.5 rounded-lg bg-[#F5F6F8] hover:bg-gray-200 text-xs font-semibold">Rincian</a>
                                    <a href="{{ route('slip-gaji.pdf', $s->id) }}" class="px-3 py-1.5 rounded-lg bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] text-xs font-bold">Unduh PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-layouts.app>
