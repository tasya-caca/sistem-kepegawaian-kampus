<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin_sdm') ?? false;
    }

    public function rules(): array
    {
        $unitId = $this->route('unit_kerja')?->id;

        return [
            'parent_id' => ['nullable', 'exists:unit_kerja,id', Rule::notIn([$unitId])],
            'kode' => ['required', 'string', 'max:30', Rule::unique('unit_kerja', 'kode')->ignore($unitId)],
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::in(['rektorat', 'biro', 'lembaga', 'upt', 'fakultas', 'prodi', 'bagian'])],
            'jenjang' => ['nullable', Rule::in(['S1', 'S2', 'Profesi'])],
            'deskripsi' => ['nullable', 'string'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode unit wajib diisi.',
            'kode.unique' => 'Kode unit sudah digunakan.',
            'nama.required' => 'Nama unit kerja wajib diisi.',
            'tipe.required' => 'Tipe unit wajib dipilih.',
            'parent_id.not_in' => 'Unit kerja tidak dapat menjadi induk dirinya sendiri.',
        ];
    }
}
