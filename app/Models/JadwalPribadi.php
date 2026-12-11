<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPribadi extends Model
{
    protected $table = 'jadwal_pribadi';

    protected $fillable = [
        'user_id',
        'judul',
        'catatan',
        'waktu_mulai',
        'diingatkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'diingatkan_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
