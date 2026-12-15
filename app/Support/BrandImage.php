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
        'dish' => [480, 480, 80],     // menu photos (shown at 78 px, sharp on 3x phones)
        'event' => [1000, 1000, 80],  // event photos (the event sheet shows them full width)
    ];

    /**
     * Largest picture accepted, in pixels. Decoding takes ~4-5 bytes per pixel whatever the file
     * size (a small PNG can be huge once unpacked): 50 MP covers any phone photo and stays
     * within the memory raised below.
     */
    public const MAX_PIXELS = 50_000_000;

    /** @return array{url: string, size: array{0: int, 1: int}} */
    public static function store(UploadedFile $file, string $slug, string $kind): array
    {
        [$maxW, $maxH, $quality] = self::KINDS[$kind] ?? throw new RuntimeException("Tipo de imagen desconocido: {$kind}");

        // Check the size from the header before decoding anything.
        $info = @getimagesize($file->getRealPath());
        if (! $info || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('La imagen es demasiado grande ('.$info[0].' × '.$info[1].' píxeles). Use una de menos de 50 megapíxeles.');
        }
        self::ensureMemory($info[0] * $info[1]);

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

    /** Room for the decoded picture plus the resized copy (and a rotated copy for phone photos). */
    private static function ensureMemory(int $pixels): void
    {
        $need = $pixels * 10 + 64 * 1024 * 1024;
        $limit = (string) ini_get('memory_limit');
        if ($limit === '-1') {
            return;
        }
        $bytes = (int) $limit * match (strtolower(substr($limit, -1))) { 'g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10, default => 1 };
        if ($bytes < $need) {
            @ini_set('memory_limit', (string) min($need, 1 << 30));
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
