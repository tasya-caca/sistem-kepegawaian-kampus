<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin_sdm') ?? false;
    }

    public function rules(): array
    {
        $jabatanId = $this->route('jabatan')?->id;

        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('jabatan', 'kode')->ignore($jabatanId)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['struktural', 'fungsional'])],
            'golongan' => ['nullable', 'string', 'max:20'],
            'tunjangan_default' => ['required', 'numeric', 'min:0'],
            'level' => ['required', 'integer', 'min:1', 'max:10'],
            'is_pimpinan' => ['nullable', 'boolean'],
            'is_atasan' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode jabatan wajib diisi.',
            'kode.unique' => 'Kode jabatan sudah terdaftar.',
            'nama.required' => 'Nama jabatan wajib diisi.',
            'tunjangan_default.required' => 'Tunjangan jabatan wajib diisi.',
        ];
    }
}
