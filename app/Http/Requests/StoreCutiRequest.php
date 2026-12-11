<?php

namespace App\Http\Requests;

use App\Models\JenisCuti;
use Illuminate\Foundation\Http\FormRequest;

class StoreCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->pegawai !== null;
    }

    public function rules(): array
    {
        $jenis = JenisCuti::find($this->input('jenis_cuti_id'));
        $lampiranRule = $jenis && $jenis->perlu_lampiran ? 'required' : 'nullable';

        $today = now()->toDateString();

        return [
            'jenis_cuti_id' => ['required', 'exists:jenis_cuti,id'],
            'tanggal_mulai' => ['required', 'date', "after_or_equal:{$today}"],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'lampiran' => [$lampiranRule, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_cuti_id.required' => 'Jenis cuti atau izin wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh memilih tanggal yang sudah berlalu (minimal hari ini).',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
            'alasan.min' => 'Alasan pengajuan minimal 5 karakter.',
            'lampiran.required' => 'Jenis cuti ini mewajibkan lampiran dokumen pendukung (PDF/JPG).',
            'lampiran.mimes' => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }
}
