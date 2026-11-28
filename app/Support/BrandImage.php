<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Brand images uploaded in Admin → Diseño. Whatever the owner uploads (a 6 MB phone photo,
 * a huge PNG logo), the tap page gets a small WebP: resized, EXIF-rotated, compressed. Keeps
 * the page under a second on a phone. Stored on the "public" disk (served from /storage).
 */
final class BrandImage
{
    public const KINDS = [
        // max width, max height, WebP quality
        'hero' => [1200, 1400, 78],
        'logo' => [480, 400, 88],
    ];

    /** @return array{url: string, size: array{0: int, 1: int}} */
    public static function store(UploadedFile $file, string $slug, string $kind): array
    {
        [$maxW, $maxH, $quality] = self::KINDS[$kind] ?? throw new RuntimeException("Tipo de imagen desconocido: {$kind}");

        $bytes = (string) file_get_contents($file->getRealPath());
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }
        $src = self::orient($src, $bytes);

        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $maxW / $w, $maxH / $h);
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagewebp($dst, null, $quality);
        $webp = (string) ob_get_clean();

        $path = "brand/{$slug}/{$kind}-".Str::lower(Str::random(10)).'.webp';
        Storage::disk('public')->put($path, $webp);

        return ['url' => '/storage/'.$path, 'size' => [$nw, $nh]];
    }

    /** Remove an earlier upload of this restaurant (never the designer's own files under /brand). */
    public static function forget(?string $url, string $slug, array $keep = []): void
    {
        if (is_string($url) && str_starts_with($url, "/storage/brand/{$slug}/") && ! in_array($url, $keep, true)) {
            Storage::disk('public')->delete(substr($url, strlen('/storage/')));
        }
    }

    /** Phone photos are often stored sideways with an EXIF "orientation" flag. */
    private static function orient(\GdImage $img, string $bytes): \GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $img;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
