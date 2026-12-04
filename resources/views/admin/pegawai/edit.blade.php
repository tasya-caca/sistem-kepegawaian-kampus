<x-layouts.app title="Ubah Data Pegawai"
    :breadcrumbs="[['label' => 'Master Pegawai', 'url' => route('admin.pegawai.index')], ['label' => 'Ubah Pegawai']]">

    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-[#1A1A1A]">Ubah Data: {{ $pegawai->nama_bergelar }}</h1>
            <p class="text-xs text-gray-500 mt-1">Perubahan unit kerja atau jabatan akan otomatis tercatat di Riwayat Kepegawaian & Audit Log.</p>
        </div>
        <a href="{{ route('pegawai.kartu', $pegawai->id) }}" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold">Lihat Kartu Profil</a>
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
                <div>
                    <label class="block text-xs font-semibold mb-1">Ganti Foto Profil</label>
                    <input type="file" name="foto" accept="image/*" class="w-full text-xs text-gray-600">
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
                <div class="mt-3 max-w-md">
                    <label class="block text-xs font-semibold mb-1">Jabatan Utama *</label>
                    <select name="jabatan_utama_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($jabatans as $j)
                            <option value="{{ $j->id }}" @selected($utamaJab == $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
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
</x-layouts.app>
