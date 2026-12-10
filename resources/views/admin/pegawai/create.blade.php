<x-layouts.app title="Tambah Pegawai Baru"
    :breadcrumbs="[['label' => 'Master Pegawai', 'url' => route('admin.pegawai.index')], ['label' => 'Tambah Pegawai']]">

    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Tambah Pegawai Baru</h1>
        <p class="text-xs text-gray-500 mt-1">Isi identitas pegawai, penempatan unit kerja, jabatan (mendukung rangkap jabatan), dan akun login.</p>
    </div>

    <form action="{{ route('admin.pegawai.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <x-card title="1. Identitas Pribadi & Kepegawaian">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">NIP *</label>
                    <input type="text" name="nip" value="{{ old('nip') }}" required placeholder="Contoh: 199505152024011001"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#FFD500] focus:outline-none">
                    @error('nip') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">NIDN (Khusus Dosen)</label>
                    <input type="text" name="nidn" value="{{ old('nidn') }}" placeholder="Contoh: 0615059501"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#FFD500] focus:outline-none">
                    @error('nidn') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Email Institusi *</label>
                    <input type="email" name="email_institusi" value="{{ old('email_institusi') }}" required placeholder="nama@unika.ac.id"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#FFD500] focus:outline-none">
                    @error('email_institusi') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Gelar Depan</label>
                    <input type="text" name="gelar_depan" value="{{ old('gelar_depan') }}" placeholder="Dr. / Prof. Dr."
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Nama tanpa gelar"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('nama_lengkap') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Gelar Belakang</label>
                    <input type="text" name="gelar_belakang" value="{{ old('gelar_belakang') }}" placeholder="S.Kom., M.Kom."
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Jenis Kelamin *</label>
                    <select name="jenis_kelamin" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">No. HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" placeholder="0812..."
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div x-data="{ previewUrl: null }">
                    <label class="block text-xs font-semibold mb-1">Foto Profil (JPG/PNG/WEBP, maks. 2 MB)</label>
                    <div class="flex items-center gap-3">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Pratinjau foto" class="w-12 h-12 rounded-full object-cover ring-2 ring-[#FFD500] shrink-0">
                        </template>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                               @change="previewUrl = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                               class="w-full text-xs text-gray-600">
                    </div>
                    @error('foto') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-card>

        <x-card title="2. Penempatan Unit, Jabatan (Bisa Rangkap), & Rekening">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipe Pegawai *</label>
                    <select name="tipe_pegawai" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="dosen" @selected(old('tipe_pegawai') === 'dosen')>Dosen</option>
                        <option value="tendik" @selected(old('tipe_pegawai') === 'tendik')>Tenaga Kependidikan (Tendik)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Status Kepegawaian *</label>
                    <select name="status_kepegawaian" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="tetap" @selected(old('status_kepegawaian') === 'tetap')>Tetap</option>
                        <option value="tidak_tetap" @selected(old('status_kepegawaian') === 'tidak_tetap')>Tidak Tetap</option>
                        <option value="kontrak" @selected(old('status_kepegawaian') === 'kontrak')>Kontrak</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tanggal Masuk *</label>
                    <input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Unit Kerja *</label>
                    <select name="unit_kerja_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" @selected(old('unit_kerja_id') == $u->id)>{{ $u->nama }} ({{ strtoupper($u->tipe) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Atasan Langsung</label>
                    <select name="atasan_id" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        <option value="">-- Tanpa Atasan / Pimpinan --</option>
                        @foreach($atasans as $at)
                            <option value="{{ $at->id }}" @selected(old('atasan_id') == $at->id)>{{ $at->nama_bergelar }} ({{ $at->nip }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Golongan / Pangkat</label>
                    <input type="text" name="golongan" value="{{ old('golongan', 'III/b') }}" placeholder="Contoh: III/b"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Bank</label>
                    <input type="text" name="nama_bank" value="{{ old('nama_bank', 'Bank Mandiri') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nomor Rekening</label>
                    <input type="text" name="no_rekening" value="{{ old('no_rekening') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="border-t border-gray-100 pt-4">
                <label class="block text-xs font-semibold mb-2">Pilih Jabatan (Centang lebih dari satu jika rangkap jabatan) *</label>
                @error('jabatan_ids') <p class="mb-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-56 overflow-y-auto p-3 rounded-xl bg-[#F5F6F8] border border-gray-200">
                    @foreach($jabatans as $j)
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="jabatan_ids[]" value="{{ $j->id }}" @checked(in_array($j->id, old('jabatan_ids', [])))>
                            <span>{{ $j->nama }} <span class="text-gray-400">({{ $j->jenis }})</span></span>
                        </label>
                    @endforeach
                </div>

                <div class="mt-3 max-w-md">
                    <label class="block text-xs font-semibold mb-1">Jabatan Utama *</label>
                    <select name="jabatan_utama_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($jabatans as $j)
                            <option value="{{ $j->id }}" @selected(old('jabatan_utama_id') == $j->id)>{{ $j->nama }} ({{ $j->jenis }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        <x-card title="3. Pembuatan Akun Login Otomatis">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="buat_akun" value="1" checked>
                    <span>Buat akun login otomatis (Password default: <code>Password123!</code>, wajib ganti saat login pertama)</span>
                </label>
                <div>
                    <label class="block text-xs font-semibold mb-1">Role Hak Akses</label>
                    <select name="role_akun" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" @selected($r->name === 'pegawai')>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.pegawai.index') }}" class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700">Batal</a>
            <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-6 py-2.5 text-sm cursor-pointer">
                Simpan Pegawai Baru
            </button>
        </div>
    </form>
</x-layouts.app>
