<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Normalisasi kode_mk & kelas serta bersihkan duplikat sebelum memasang unique index
        $rows = DB::table('beban_mengajar')->orderBy('id')->get();
        $prioritasStatus = [
            'disetujui' => 3,
            'menunggu' => 2,
            'ditolak' => 1,
        ];

        $groups = [];
        foreach ($rows as $row) {
            $kodeUpper = strtoupper(trim((string) $row->kode_mk));
            $kelasUpper = strtoupper(trim((string) $row->kelas));

            if ($kodeUpper !== $row->kode_mk || $kelasUpper !== $row->kelas) {
                DB::table('beban_mengajar')->where('id', $row->id)->update([
                    'kode_mk' => $kodeUpper,
                    'kelas' => $kelasUpper,
                ]);
            }

            $key = "{$row->pegawai_id}|{$row->tahun_akademik}|{$row->semester}|{$kodeUpper}|{$kelasUpper}";
            $groups[$key][] = $row;
        }

        $idsToDelete = [];
        foreach ($groups as $items) {
            if (count($items) <= 1) {
                continue;
            }

            usort($items, function ($a, $b) use ($prioritasStatus) {
                $prioA = $prioritasStatus[$a->status_verifikasi] ?? 0;
                $prioB = $prioritasStatus[$b->status_verifikasi] ?? 0;

                if ($prioA !== $prioB) {
                    return $prioB <=> $prioA;
                }

                return $b->id <=> $a->id;
            });

            // Simpan elemen pertama (prioritas tertinggi / terbaru), hapus sisanya
            for ($i = 1; $i < count($items); $i++) {
                $idsToDelete[] = $items[$i]->id;
            }
        }

        if (! empty($idsToDelete)) {
            foreach (array_chunk($idsToDelete, 200) as $chunk) {
                DB::table('beban_mengajar')->whereIn('id', $chunk)->delete();
            }
        }

        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->unique(
                ['pegawai_id', 'tahun_akademik', 'semester', 'kode_mk', 'kelas'],
                'beban_mengajar_unique_mk_kelas'
            );
        });
    }

    public function down(): void
    {
        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->dropUnique('beban_mengajar_unique_mk_kelas');
        });
    }
};
