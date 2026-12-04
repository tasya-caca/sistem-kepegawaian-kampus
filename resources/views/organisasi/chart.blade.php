<x-layouts.app title="Bagan Organisasi Interaktif" :breadcrumbs="[['label' => 'Pimpinan'], ['label' => 'Bagan Organisasi']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Bagan Organisasi Universitas Katolik Soegijapranata</h1>
        <p class="text-xs text-gray-500 mt-1">Struktur hierarkis dinamis dari tabel Unit Kerja dan pemangku jabatan. Klik nama pegawai untuk membuka Kartu Profil.</p>
    </div>

    <div class="-ml-4">
        @foreach($roots as $root)
            @include('organisasi._org_node', ['node' => $root, 'depth' => 0])
        @endforeach
    </div>
</x-layouts.app>
