<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kontrak;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KontrakController extends Controller
{
    public function store(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $data = $request->validate([
            'nomor_kontrak' => ['required', 'string', 'max:100'],
            'jenis_kontrak' => ['required', 'string', 'max:80'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(['aktif', 'selesai', 'diperpanjang'])],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nomor_kontrak.required' => 'Nomor kontrak wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai kontrak tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $kontrak = DB::transaction(function () use ($pegawai, $data) {
            if ($data['status'] === 'aktif') {
                Kontrak::where('pegawai_id', $pegawai->id)
                    ->where('status', 'aktif')
                    ->update(['status' => 'diperpanjang']);
            }

            $created = Kontrak::create([
                'pegawai_id' => $pegawai->id,
                'nomor_kontrak' => $data['nomor_kontrak'],
                'jenis_kontrak' => $data['jenis_kontrak'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            if ($pegawai->user_id && $data['status'] === 'aktif') {
                Notifikasi::create([
                    'user_id' => $pegawai->user_id,
                    'judul' => 'Pembaruan Kontrak Kerja',
                    'pesan' => "Kontrak nomor {$created->nomor_kontrak} ({$created->jenis_kontrak}) berlaku s.d. {$created->tanggal_selesai->format('d/m/Y')}.",
                    'tipe' => 'info',
                    'url' => '/pegawai/' . $pegawai->id . '/kartu',
                ]);
            }

            AuditLoggerService::log('TAMBAH_KONTRAK_PEGAWAI', Kontrak::class, $created->id, null, $created->toArray());

            return $created;
        });

        return back()->with('success', "Kontrak {$kontrak->nomor_kontrak} berhasil ditambahkan.");
    }

    public function update(Request $request, Kontrak $kontrak): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['aktif', 'selesai', 'diperpanjang'])],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:' . $kontrak->tanggal_mulai->format('Y-m-d')],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $kontrak->toArray();

        DB::transaction(function () use ($kontrak, $data, $old) {
            if ($data['status'] === 'aktif') {
                Kontrak::where('pegawai_id', $kontrak->pegawai_id)
                    ->where('id', '!=', $kontrak->id)
                    ->where('status', 'aktif')
                    ->update(['status' => 'diperpanjang']);
            }

            $kontrak->update($data);
            AuditLoggerService::log('UBAH_KONTRAK_PEGAWAI', Kontrak::class, $kontrak->id, $old, $kontrak->fresh()->toArray());
        });

        return back()->with('success', "Status kontrak {$kontrak->nomor_kontrak} berhasil diperbarui.");
    }
}
