<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLoggerService
{
    public static function log(
        string $aksi,
        ?string $modelType = null,
        ?int $modelId = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?int $userId = null
    ): void {
        try {
            AuditLog::create([
                'user_id' => $userId ?? Auth::id(),
                'aksi' => $aksi,
                'model_type' => $modelType,
                'model_id' => $modelId,
                'data_lama' => $dataLama,
                'data_baru' => $dataBaru,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Jangan menghentikan proses utama jika pencatatan log gagal
        }
    }
}
