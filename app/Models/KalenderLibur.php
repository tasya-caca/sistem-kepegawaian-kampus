<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KalenderLibur extends Model
{
    protected $table = 'kalender_libur';

    protected $fillable = [
        'tanggal',
        'nama',
        'jenis',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }
}
