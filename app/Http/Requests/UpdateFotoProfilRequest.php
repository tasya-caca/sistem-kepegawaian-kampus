<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFotoProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->pegawai !== null;
    }

    /**
     * Aturan validasi unggah foto pegawai yang dipakai ulang di seluruh form.
     *
     * @return array<int, string>
     */
    public static function fotoRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:2048',
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk unggah foto pegawai.
     *
     * @return array<string, string>
     */
    public static function fotoMessages(): array
    {
        return [
            'foto.required' => 'Silakan pilih file foto terlebih dahulu.',
            'foto.image' => 'Berkas yang diunggah harus berupa gambar yang valid.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran file foto maksimal 2 MB.',
        ];
    }

    public function rules(): array
    {
        return [
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string'],
            'foto' => self::fotoRules(false),
        ];
    }

    public function messages(): array
    {
        return array_merge(self::fotoMessages(), [
            'no_hp.max' => 'Nomor HP maksimal 30 karakter.',
        ]);
    }
}
