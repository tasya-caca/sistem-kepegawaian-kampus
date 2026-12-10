<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin_sdm') ?? false;
    }

    public function rules(): array
    {
        return [
            'nip' => ['required', 'string', 'max:30', 'unique:pegawai,nip'],
            'nidn' => ['nullable', 'string', 'max:30', 'unique:pegawai,nidn'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:40'],
            'gelar_belakang' => ['nullable', 'string', 'max:60'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email_institusi' => ['required', 'email', 'max:150', 'unique:users,email'],
            'foto' => UpdateFotoProfilRequest::fotoRules(false),
            'tipe_pegawai' => ['required', Rule::in(['dosen', 'tendik'])],
            'status_kepegawaian' => ['required', Rule::in(['tetap', 'tidak_tetap', 'kontrak'])],
            'unit_kerja_id' => ['required', 'exists:unit_kerja,id'],
            'atasan_id' => ['nullable', 'exists:pegawai,id'],
            'golongan' => ['nullable', 'string', 'max:20'],
            'pangkat' => ['nullable', 'string', 'max:60'],
            'no_rekening' => ['nullable', 'string', 'max:50'],
            'nama_bank' => ['nullable', 'string', 'max:60'],
            'tanggal_masuk' => ['required', 'date'],
            'jabatan_ids' => ['required', 'array', 'min:1'],
            'jabatan_ids.*' => ['exists:jabatan,id'],
            'jabatan_utama_id' => ['required', 'exists:jabatan,id'],
            'role_akun' => ['nullable', 'string', 'exists:roles,name'],
            'buat_akun' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return array_merge(UpdateFotoProfilRequest::fotoMessages(), [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar.',
            'nidn.unique' => 'NIDN sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email_institusi.required' => 'Email institusi wajib diisi.',
            'email_institusi.unique' => 'Email institusi sudah digunakan akun lain.',
            'unit_kerja_id.required' => 'Unit kerja wajib dipilih.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'jabatan_ids.required' => 'Minimal pilih satu jabatan.',
        ]);
    }
}
