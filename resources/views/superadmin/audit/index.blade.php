<x-layouts.app title="Audit Log Sistem" :breadcrumbs="[['label' => 'Super Admin (BMSI)'], ['label' => 'Audit Log']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Audit Log & Jejak Perubahan Data</h1>
        <p class="text-xs text-gray-500 mt-1">Rekam jejak seluruh perubahan data pegawai, penggajian, hak akses, dan aktivitas keamanan.</p>
    </div>

    <x-card class="mb-5">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <select name="user_id" class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua Pengguna</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected($userId == $u->id)>{{ $u->name }} ({{ $u->nip_nidn }})</option>
                @endforeach
            </select>
            <input type="text" name="aksi" value="{{ $aksi }}" placeholder="Cari aksi (mis. PEGAWAI, GAJI)..." class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
            <input type="date" name="tanggal" value="{{ $tanggal }}" class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2 text-sm cursor-pointer">Saring Log</button>
        </form>
    </x-card>

    <x-card title="Rekaman Audit ({{ $logs->total() }})">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#F5F6F8]">
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Pelaku</th>
                        <th class="py-3 px-4">Aksi & Target</th>
                        <th class="py-3 px-4">Perubahan Data</th>
                        <th class="py-3 px-4">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($logs as $log)
                        <tr class="hover:bg-gray-50 align-top">
                            <td class="py-3 px-4 font-mono whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="py-3 px-4 font-semibold">{{ $log->user?->name ?? 'Sistem/Guest' }}</td>
                            <td class="py-3 px-4">
                                <x-badge type="unika">{{ $log->aksi }}</x-badge>
                                @if($log->model_type)
                                    <div class="text-[11px] text-gray-500 mt-1">{{ class_basename($log->model_type) }} #{{ $log->model_id }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 max-w-md">
                                @if($log->data_lama || $log->data_baru)
                                    <details class="cursor-pointer">
                                        <summary class="text-sky-700 font-semibold">Lihat Detail JSON</summary>
                                        <div class="mt-1 space-y-1 font-mono text-[10px] bg-[#F5F6F8] p-2 rounded">
                                            @if($log->data_lama) <div><strong>Lama:</strong> {{ json_encode($log->data_lama) }}</div> @endif
                                            @if($log->data_baru) <div><strong>Baru:</strong> {{ json_encode($log->data_baru) }}</div> @endif
                                        </div>
                                    </details>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-gray-500">{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </x-card>
</x-layouts.app>
