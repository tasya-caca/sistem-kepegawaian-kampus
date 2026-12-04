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
            'tahun_akademik' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(['gasal', 'genap', 'pendek'])],
            'kode_mk' => ['required', 'string', 'max:30'],
            'nama_mk' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:8'],
            'kelas' => ['required', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_akademik.required' => 'Tahun akademik wajib diisi.',
            'semester.required' => 'Semester wajib dipilih.',
            'kode_mk.required' => 'Kode mata kuliah wajib diisi.',
            'nama_mk.required' => 'Nama mata kuliah wajib diisi.',
            'sks.required' => 'Jumlah SKS wajib diisi.',
            'sks.min' => 'Minimal 1 SKS.',
            'sks.max' => 'Maksimal 8 SKS per mata kuliah.',
            'kelas.required' => 'Kelas wajib diisi.',
        ];
    }
}
