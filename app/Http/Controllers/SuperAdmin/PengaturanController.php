<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $pengaturans = Pengaturan::orderBy('grup')->orderBy('id')->get();

        return view('superadmin.pengaturan.index', compact('pengaturans'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        $old = Pengaturan::pluck('nilai', 'kunci')->all();
        foreach ($data['settings'] as $kunci => $nilai) {
            Pengaturan::setValue($kunci, (string) ($nilai ?? ''));
        }

        AuditLoggerService::log('UBAH_PENGATURAN_SISTEM', Pengaturan::class, null, $old, $data['settings']);

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function backupDatabase(): StreamedResponse
    {
        AuditLoggerService::log('BACKUP_DATABASE', null, null, null, ['driver' => config('database.default')]);
        $filename = 'backup_simpeg_unika_' . now()->format('Ymd_His') . '.sql';

        return response()->streamDownload(function () {
            $pdo = DB::connection()->getPdo();
            $tables = [];
            $driver = DB::connection()->getDriverName();

            if ($driver === 'mysql') {
                $tables = array_map('current', $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM));
            } else {
                $tables = array_map('current', $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_NUM));
            }

            echo "-- SIMPEG Unika Soegijapranata Database Backup\n";
            echo '-- Generated: ' . now()->toDateTimeString() . "\n\n";

            foreach ($tables as $table) {
                $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
                echo "-- Table: {$table} (" . count($rows) . " rows)\n";
                foreach ($rows as $row) {
                    $cols = implode('`, `', array_keys($row));
                    $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                    echo "INSERT INTO `{$table}` (`{$cols}`) VALUES ({$vals});\n";
                }
                echo "\n";
            }
        }, $filename, ['Content-Type' => 'application/sql']);
    }
}
