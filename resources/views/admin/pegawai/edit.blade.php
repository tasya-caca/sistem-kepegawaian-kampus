<x-layouts.app title="Ubah Data Pegawai"
    :breadcrumbs="[['label' => 'Master Pegawai', 'url' => route('admin.pegawai.index')], ['label' => 'Ubah Pegawai']]">

    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-4">
            <x-avatar :pegawai="$pegawai" size="xl" :border="true" />
            <div>
                <h1 class="text-xl font-bold text-[#1A1A1A]">Ubah Data: {{ $pegawai->nama_bergelar }}</h1>
                <p class="text-xs text-gray-500 mt-1">Perubahan unit kerja atau jabatan akan otomatis tercatat di Riwayat Kepegawaian & Audit Log.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if($pegawai->foto_path)
                <form action="{{ route('admin.pegawai.foto.destroy', $pegawai->id) }}" method="POST" onsubmit="return confirm('Hapus foto profil pegawai ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 px-3.5 py-2 text-xs font-semibold cursor-pointer">
                        Hapus Foto
                    </button>
                </form>
            @endif
            <a href="{{ route('pegawai.kartu', $pegawai->id) }}" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold">Lihat Kartu Profil</a>
        </div>
    </div>

    <form action="{{ route('admin.pegawai.update', $pegawai->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <x-card title="1. Identitas Pribadi">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">NIP *</label>
                    <input type="text" name="nip" value="{{ old('nip', $pegawai->nip) }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('nip') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">NIDN</label>
                    <input type="text" name="nidn" value="{{ old('nidn', $pegawai->nidn) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Email Institusi *</label>
                    <input type="email" name="email_institusi" value="{{ old('email_institusi', $pegawai->email_institusi) }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('email_institusi') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Gelar Depan</label>
                    <input type="text" name="gelar_depan" value="{{ old('gelar_depan', $pegawai->gelar_depan) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $pegawai->nama_lengkap) }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Gelar Belakang</label>
                    <input type="text" name="gelar_belakang" value="{{ old('gelar_belakang', $pegawai->gelar_belakang) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="L" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === 'P')>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">No. HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $pegawai->no_hp) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div x-data="{ previewUrl: null }">
                    <label class="block text-xs font-semibold mb-1">Ganti Foto Profil (JPG/PNG/WEBP, maks. 2 MB)</label>
                    <div class="flex items-center gap-3">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Pratinjau foto baru" class="w-12 h-12 rounded-full object-cover ring-2 ring-[#FFD500] shrink-0">
                        </template>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                               @change="previewUrl = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                               class="w-full text-xs text-gray-600">
                    </div>
                    @error('foto') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-card>

        <x-card title="2. Penempatan Unit, Jabatan & Status">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipe Pegawai</label>
                    <select name="tipe_pegawai" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="dosen" @selected(old('tipe_pegawai', $pegawai->tipe_pegawai) === 'dosen')>Dosen</option>
                        <option value="tendik" @selected(old('tipe_pegawai', $pegawai->tipe_pegawai) === 'tendik')>Tendik</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Status Kepegawaian</label>
                    <select name="status_kepegawaian" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="tetap" @selected(old('status_kepegawaian', $pegawai->status_kepegawaian) === 'tetap')>Tetap</option>
                        <option value="tidak_tetap" @selected(old('status_kepegawaian', $pegawai->status_kepegawaian) === 'tidak_tetap')>Tidak Tetap</option>
                        <option value="kontrak" @selected(old('status_kepegawaian', $pegawai->status_kepegawaian) === 'kontrak')>Kontrak</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tanggal Masuk</label>
                    <input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', $pegawai->tanggal_masuk?->format('Y-m-d')) }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Unit Kerja</label>
                    <select name="unit_kerja_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" @selected(old('unit_kerja_id', $pegawai->unit_kerja_id) == $u->id)>{{ $u->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Atasan Langsung</label>
                    <select name="atasan_id" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="">-- Tanpa Atasan --</option>
                        @foreach($atasans as $at)
                            <option value="{{ $at->id }}" @selected(old('atasan_id', $pegawai->atasan_id) == $at->id)>{{ $at->nama_bergelar }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Golongan</label>
                    <input type="text" name="golongan" value="{{ old('golongan', $pegawai->golongan) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Bank</label>
                    <input type="text" name="nama_bank" value="{{ old('nama_bank', $pegawai->nama_bank) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">No. Rekening</label>
                    <input type="text" name="no_rekening" value="{{ old('no_rekening', $pegawai->no_rekening) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $pegawai->is_aktif))>
                        <span class="font-semibold">Status Pegawai Aktif</span>
                    </label>
                </div>
            </div>

            @php
                $selectedJabs = old('jabatan_ids', $pegawai->jabatans->pluck('id')->all());
                $utamaJab = old('jabatan_utama_id', $pegawai->jabatans->firstWhere('pivot.is_utama', true)?->id ?? $pegawai->jabatans->first()?->id);
            @endphp
            <div class="border-t border-gray-100 pt-4">
                <label class="block text-xs font-semibold mb-2">Jabatan (Dukung Rangkap Jabatan) *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-56 overflow-y-auto p-3 rounded-xl bg-[#F5F6F8] border border-gray-200">
                    @foreach($jabatans as $j)
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="jabatan_ids[]" value="{{ $j->id }}" @checked(in_array($j->id, $selectedJabs))>
                            <span>{{ $j->nama }} ({{ $j->jenis }})</span>
                        </label>
                    @endforeach
                </div>
                @error('jabatan_ids') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                <div class="mt-3 max-w-md">
                    <label class="block text-xs font-semibold mb-1">Jabatan Utama *</label>
                    <select name="jabatan_utama_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($jabatans as $j)
                            <option value="{{ $j->id }}" @selected($utamaJab == $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                    @error('jabatan_utama_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-card>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.pegawai.index') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700">Batal</a>
            <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-6 py-2.5 text-sm cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </form>

    <!-- Manajemen Masa Kontrak Kerja -->
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-5">
        <x-card title="Tambah / Perpanjang Kontrak" class="lg:col-span-1">
            <form action="{{ route('admin.pegawai.kontrak.store', $pegawai->id) }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Nomor Kontrak / SK *</label>
                    <input type="text" name="nomor_kontrak" required placeholder="Contoh: 045/SK-SDM/2026"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('nomor_kontrak') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jenis Kontrak *</label>
                        <select name="jenis_kontrak" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="PKWT">PKWT</option>
                            <option value="Dosen Tidak Tetap">Dosen Tidak Tetap</option>
                            <option value="Kontrak Tahunan">Kontrak Tahunan</option>
                            <option value="Pengangkatan Tetap">Pengangkatan Tetap</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status *</label>
                        <select name="status" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="aktif">Aktif</option>
                            <option value="diperpanjang">Diperpanjang</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tanggal Mulai *</label>
                        <input type="date" name="tanggal_mulai" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tanggal Selesai *</label>
                        <input type="date" name="tanggal_selesai" value="{{ now()->addYear()->format('Y-m-d') }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @error('tanggal_selesai') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Keterangan</label>
                    <input type="text" name="keterangan" placeholder="Catatan perpanjangan..." class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#1A1A1A] hover:bg-black text-[#FFD500] font-bold py-2.5 text-sm cursor-pointer">
                    Simpan Kontrak Baru
                </button>
            </form>
        </x-card>

        <x-card title="Riwayat Kontrak Pegawai ({{ $pegawai->kontrak->count() }})" class="lg:col-span-2">
            @if($pegawai->kontrak->isEmpty())
                <x-empty-state title="Belum Ada Data Kontrak" description="Pegawai tetap atau belum memiliki catatan kontrak kerja." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 uppercase text-gray-500 bg-[#F5F6F8]">
                                <th class="py-2.5 px-3">Nomor & Jenis</th>
                                <th class="py-2.5 px-3">Berlaku</th>
                                <th class="py-2.5 px-3">Tanggal Selesai</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3 text-right">Ubah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($pegawai->kontrak as $ktr)
                                @php($kForm = 'form-kontrak-' . $ktr->id)
                                <tr>
                                    <td class="py-2.5 px-3">
                                        <div class="font-semibold text-[#1A1A1A]">{{ $ktr->nomor_kontrak }}</div>
                                        <div class="text-gray-500">{{ $ktr->jenis_kontrak }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">{{ $ktr->tanggal_mulai->format('d/m/Y') }}</td>
                                    <td class="py-2.5 px-3">
                                        <input type="date" form="{{ $kForm }}" name="tanggal_selesai" value="{{ $ktr->tanggal_selesai->format('Y-m-d') }}"
                                               class="rounded-lg border border-gray-300 px-2 py-1 text-xs">
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <select form="{{ $kForm }}" name="status" class="rounded-lg border border-gray-300 px-2 py-1 text-xs">
                                            <option value="aktif" @selected($ktr->status === 'aktif')>Aktif</option>
                                            <option value="diperpanjang" @selected($ktr->status === 'diperpanjang')>Diperpanjang</option>
                                            <option value="selesai" @selected($ktr->status === 'selesai')>Selesai</option>
                                        </select>
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <form id="{{ $kForm }}" action="{{ route('admin.kontrak.update', $ktr->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="rounded-lg bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-2.5 py-1 text-xs cursor-pointer">
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
