<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'grup',
        'label',
    ];

    public static function getValue(string $kunci, mixed $default = null): mixed
    {
        return Cache::remember("pengaturan.{$kunci}", 300, function () use ($kunci, $default) {
            return static::where('kunci', $kunci)->value('nilai') ?? $default;
        });
    }

    public static function setValue(string $kunci, mixed $nilai, string $grup = 'umum', ?string $label = null): void
    {
        static::updateOrCreate(
            ['kunci' => $kunci],
            array_filter([
                'nilai' => (string) $nilai,
                'grup' => $grup,
                'label' => $label,
            ], fn ($v) => $v !== null)
        );
        Cache::forget("pengaturan.{$kunci}");
    }
}
