<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBebanMengajarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->pegawai?->tipe_pegawai === 'dosen';
    }

    public function rules(): array
    {
        return [
            'mata_kuliah_id' => ['required', 'integer', 'exists:mata_kuliah,id'],
            'tahun_akademik' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(['gasal', 'genap', 'pendek'])],
            'kelas' => ['required', 'string', 'max:20'],
            'skema_pengampuan' => ['nullable', Rule::in(['penuh', 'paruh_1', 'paruh_2', 'team_teaching'])],
            'tanggal_mulai' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'mata_kuliah_id.required' => 'Mata kuliah wajib dipilih dari daftar resmi prodi/fakultas.',
            'mata_kuliah_id.exists' => 'Mata kuliah yang dipilih tidak ditemukan di master kurikulum.',
            'tahun_akademik.required' => 'Tahun akademik wajib diisi.',
            'semester.required' => 'Semester wajib dipilih.',
            'kelas.required' => 'Kelas wajib diisi.',
            'skema_pengampuan.in' => 'Skema pengampuan tidak valid.',
            'tanggal_mulai.date' => 'Format tanggal mulai mengajar tidak valid.',
        ];
    }
}
