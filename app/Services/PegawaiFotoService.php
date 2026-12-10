<?php

namespace App\Services;

use App\Models\Pegawai;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PegawaiFotoService
{
    public const TARGET_SIZE = 400;

    /**
     * Crop persegi & resize (400x400) lalu simpan foto ke disk public/foto-pegawai.
     * File foto lama otomatis dihapus bila ada, dan perubahan dicatat di Audit Log.
     */
    public function upload(UploadedFile $file, Pegawai $pegawai, ?int $actorUserId = null): string
    {
        $hadOldPhoto = ! empty($pegawai->foto_path);
        $oldPath = $pegawai->foto_path;

        [$binary, $ext] = $this->processSquareImage($file);
        $newPath = 'foto-pegawai/' . Str::random(40) . '.' . $ext;

        Storage::disk('public')->put($newPath, $binary);

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $pegawai->update(['foto_path' => $newPath]);

        AuditLoggerService::log(
            $hadOldPhoto ? 'GANTI_FOTO_PEGAWAI' : 'UNGGAH_FOTO_PEGAWAI',
            Pegawai::class,
            $pegawai->id,
            ['memiliki_foto' => $hadOldPhoto],
            ['memiliki_foto' => true, 'pegawai_nip' => $pegawai->nip, 'pegawai_nama' => $pegawai->nama_lengkap],
            $actorUserId
        );

        return $newPath;
    }

    /**
     * Hapus foto profil pegawai (kembali ke avatar inisial) dan catat di Audit Log.
     */
    public function delete(Pegawai $pegawai, string $aksi = 'HAPUS_FOTO_PEGAWAI', ?int $actorUserId = null): bool
    {
        if (empty($pegawai->foto_path)) {
            return false;
        }

        if (Storage::disk('public')->exists($pegawai->foto_path)) {
            Storage::disk('public')->delete($pegawai->foto_path);
        }

        $pegawai->update(['foto_path' => null]);

        AuditLoggerService::log(
            $aksi,
            Pegawai::class,
            $pegawai->id,
            ['memiliki_foto' => true],
            ['memiliki_foto' => false, 'pegawai_nip' => $pegawai->nip, 'pegawai_nama' => $pegawai->nama_lengkap],
            $actorUserId
        );

        return true;
    }

    /**
     * Crop bagian tengah gambar menjadi persegi lalu resize menjadi 400x400 piksel.
     *
     * @return array{0: string, 1: string} [binaryData, extension]
     */
    protected function processSquareImage(UploadedFile $file): array
    {
        $raw = file_get_contents($file->getRealPath());
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $src = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (! $src) {
            throw new \RuntimeException('Berkas gambar tidak valid atau gagal diproses.');
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $side = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $side) / 2);
        $srcY = (int) floor(($srcH - $side) / 2);

        $dst = imagecreatetruecolor(self::TARGET_SIZE, self::TARGET_SIZE);
        if (in_array($ext, ['png', 'webp'], true)) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, self::TARGET_SIZE, self::TARGET_SIZE, $transparent);
        } else {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, self::TARGET_SIZE, self::TARGET_SIZE, $white);
        }

        imagecopyresampled(
            $dst,
            $src,
            0,
            0,
            $srcX,
            $srcY,
            self::TARGET_SIZE,
            self::TARGET_SIZE,
            $side,
            $side
        );

        ob_start();
        $outExt = match ($ext) {
            'png' => (function () use ($dst) {
                imagepng($dst, null, 6);

                return 'png';
            })(),
            'webp' => (function () use ($dst) {
                imagewebp($dst, null, 88);

                return 'webp';
            })(),
            default => (function () use ($dst) {
                imagejpeg($dst, null, 88);

                return 'jpg';
            })(),
        };
        $binary = (string) ob_get_clean();
        unset($src, $dst);

        return [$binary, $outExt];
    }
}
