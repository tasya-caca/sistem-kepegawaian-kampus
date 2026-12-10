<?php

namespace App\Observers;

use App\Models\Penggajian;
use RuntimeException;

class PenggajianObserver
{
    private static bool $authorizedTransition = false;

    /**
     * Jalankan transisi status terkontrol dari PayrollService (lock, release, unlock).
     */
    public static function allowTransition(callable $callback): mixed
    {
        $previous = self::$authorizedTransition;
        self::$authorizedTransition = true;

        try {
            return $callback();
        } finally {
            self::$authorizedTransition = $previous;
        }
    }

    public function updating(Penggajian $penggajian): void
    {
        $originalStatus = $penggajian->getOriginal('status');
        $newStatus = $penggajian->status;

        if ($originalStatus === 'draft') {
            return;
        }

        if (
            self::$authorizedTransition
            && $originalStatus === 'locked'
            && in_array($newStatus, ['released', 'draft'], true)
        ) {
            return;
        }

        throw new RuntimeException('Periode penggajian yang sudah dikunci atau dirilis tidak dapat diubah.');
    }

    public function deleting(Penggajian $penggajian): void
    {
        if ($penggajian->getOriginal('status') !== 'draft') {
            throw new RuntimeException('Periode penggajian yang sudah dikunci atau dirilis tidak dapat dihapus.');
        }
    }
}
