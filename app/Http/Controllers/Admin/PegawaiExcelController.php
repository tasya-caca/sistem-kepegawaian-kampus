<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Support\CsvSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiExcelController extends Controller
{
    public function export(): StreamedResponse
    {
        $pegawais = Pegawai::with(['unitKerja', 'jabatans', 'atasan'])->orderBy('nama_lengkap')->get();

        return response()->streamDownload(function () use ($pegawais) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIP', 'NIDN', 'Nama Bergelar', 'Tipe', 'Status', 'Unit Kerja', 'Jabatan', 'Golongan', 'Email', 'No HP', 'Tanggal Masuk']);
            foreach ($pegawais as $p) {
                fputcsv($out, CsvSanitizer::escapeRow([
                    $p->nip,
                    $p->nidn ?? '',
                    $p->nama_bergelar,
                    $p->tipe_pegawai,
                    $p->status_kepegawaian,
                    $p->unitKerja?->nama ?? '-',
                    $p->ringkasan_jabatan,
                    $p->golongan ?? '-',
                    $p->email_institusi ?? '-',
                    $p->no_hp ?? '-',
                    $p->tanggal_masuk?->format('Y-m-d'),
                ]));
            }
            fclose($out);
        }, 'Data_Pegawai_Unika_' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['nip', 'nidn', 'nama_lengkap', 'email', 'tipe_pegawai', 'status_kepegawaian', 'kode_unit', 'kode_jabatan', 'golongan', 'tanggal_masuk']);
            fputcsv($out, ['199801012026011001', '0601019801', 'Contoh Dosen Baru', 'contoh.dosen@unika.ac.id', 'dosen', 'tetap', 'FIKOM-SI', 'FUNG-AA', 'III/b', '2026-01-10']);
            fclose($out);
        }, 'Template_Impor_Pegawai_Unika.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih berkas CSV template terlebih dahulu.',
            'file.mimes' => 'Format berkas harus CSV sesuai template.',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $firstLine = fgets($handle) ?: '';
        $delimiter = str_contains($firstLine, ';') && ! str_contains($firstLine, ',') ? ';' : ',';
        rewind($handle);
        $header = fgetcsv($handle, 0, $delimiter);
        $imported = 0;

        DB::transaction(function () use ($handle, $delimiter, &$imported) {
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (isset($row[0])) {
                    $row[0] = ltrim($row[0], "\xEF\xBB\xBF");
                }
                if (count($row) < 8 || empty($row[0])) {
                    continue;
                }

                [$nip, $nidn, $nama, $email, $tipe, $status, $kodeUnit, $kodeJab] = array_map('trim', array_pad($row, 10, ''));
                $golongan = trim($row[8] ?? 'III/a');
                $tglMasuk = trim($row[9] ?? now()->format('Y-m-d'));

                $unit = UnitKerja::where('kode', $kodeUnit)->first() ?? UnitKerja::first();
                $jabatan = Jabatan::where('kode', $kodeJab)->first() ?? Jabatan::first();

                if (Pegawai::where('nip', $nip)->exists()) {
                    continue;
                }

                $user = User::create([
                    'nip_nidn' => $nip,
                    'name' => $nama,
                    'email' => $email ?: "{$nip}@unika.ac.id",
                    'password' => Hash::make('Password123!'),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $user->assignRole('pegawai');

                $peg = Pegawai::create([
                    'user_id' => $user->id,
                    'nip' => $nip,
                    'nidn' => $nidn ?: null,
                    'nama_lengkap' => $nama,
                    'email_institusi' => $user->email,
                    'tipe_pegawai' => in_array($tipe, ['dosen', 'tendik']) ? $tipe : 'tendik',
                    'status_kepegawaian' => in_array($status, ['tetap', 'tidak_tetap', 'kontrak']) ? $status : 'tetap',
                    'unit_kerja_id' => $unit->id,
                    'golongan' => $golongan,
                    'tanggal_masuk' => $tglMasuk ?: now()->format('Y-m-d'),
                    'is_aktif' => true,
                ]);

                if ($jabatan) {
                    $peg->jabatans()->attach($jabatan->id, [
                        'unit_kerja_id' => $unit->id,
                        'is_utama' => true,
                        'tanggal_mulai' => $peg->tanggal_masuk,
                    ]);
                }

                $imported++;
            }
        });
        fclose($handle);

        AuditLoggerService::log('IMPOR_MASSAL_PEGAWAI', Pegawai::class, null, null, ['jumlah_diimpor' => $imported]);

        return back()->with('success', "Impor massal selesai: {$imported} pegawai baru berhasil ditambahkan.");
    }
}
