<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin_sdm') ?? false;
    }

    public function rules(): array
    {
        $pegawai = $this->route('pegawai');
        $pegawaiId = $pegawai?->id;
        $userId = $pegawai?->user_id;

        return [
            'nip' => ['required', 'string', 'max:30', Rule::unique('pegawai', 'nip')->ignore($pegawaiId)],
            'nidn' => ['nullable', 'string', 'max:30', Rule::unique('pegawai', 'nidn')->ignore($pegawaiId)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:40'],
            'gelar_belakang' => ['nullable', 'string', 'max:60'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email_institusi' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($userId),
                Rule::unique('pegawai', 'email_institusi')->ignore($pegawaiId),
            ],
            'foto' => UpdateFotoProfilRequest::fotoRules(false),
            'tipe_pegawai' => ['required', Rule::in(['dosen', 'tendik'])],
            'status_kepegawaian' => ['required', Rule::in(['tetap', 'tidak_tetap', 'kontrak'])],
            'unit_kerja_id' => ['required', 'exists:unit_kerja,id'],
            'atasan_id' => ['nullable', 'exists:pegawai,id', Rule::notIn([$pegawaiId])],
            'golongan' => ['nullable', 'string', 'max:20'],
            'pangkat' => ['nullable', 'string', 'max:60'],
            'no_rekening' => ['nullable', 'string', 'max:50'],
            'nama_bank' => ['nullable', 'string', 'max:60'],
            'tanggal_masuk' => ['required', 'date'],
            'is_aktif' => ['nullable', 'boolean'],
            'jabatan_ids' => ['required', 'array', 'min:1'],
            'jabatan_ids.*' => ['exists:jabatan,id'],
            'jabatan_utama_id' => ['required', 'exists:jabatan,id', Rule::in($this->input('jabatan_ids', []))],
        ];
    }

    public function messages(): array
    {
        return array_merge(UpdateFotoProfilRequest::fotoMessages(), [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar pada pegawai lain.',
            'email_institusi.unique' => 'Email institusi sudah digunakan pegawai lain.',
            'atasan_id.not_in' => 'Pegawai tidak dapat menjadi atasan bagi dirinya sendiri.',
            'jabatan_ids.required' => 'Minimal pilih satu jabatan.',
            'jabatan_utama_id.in' => 'Jabatan utama harus termasuk dalam daftar jabatan yang dipilih.',
        ]);
    }
}
