<?php

namespace App\Support;

/**
 * Versioned URLs for the brand files in public/brand/ (logos, hero photos, menu photos, menu.html…).
 *
 * Hostinger's CDN caches static files for hours by URL, so a replaced image kept its old copy.
 * The tap page therefore links /brand/x/logo.webp as /brand/x/logo.1a2b3c4d.webp, where the
 * 8 characters are the start of the file's md5: new content, new URL. The stored data keeps the
 * plain path. public/.htaccess serves the versioned name from the real file without PHP; the
 * route `brand.versioned` does the same when the rewrite isn't there (local server, tests).
 *
 * Hashes come from bootstrap/cache/brand-assets.php (`php artisan tap:assets`, run by the release
 * script), checked against each file's size and mtime; a file that changed since is hashed again.
 * Uploaded images (/storage/brand/…) already get a new random name per upload and are left alone.
 */
class BrandAsset
{
    public const VERSIONED = '/^(brand\/.+)\.([0-9a-f]{8})(\.[A-Za-z0-9]+)$/';

    private static ?array $manifest = null;

    /** @var array<string, string> per-request memo */
    private static array $memo = [];

    public static function manifestPath(): string
    {
        return app()->bootstrapPath('cache/brand-assets.php');
    }

    /** "/brand/x/logo.webp" → "/brand/x/logo.1a2b3c4d.webp". Anything else comes back unchanged. */
    public static function url(?string $path): ?string
    {
        if ($path === null || ! str_starts_with($path, '/brand/') || str_contains($path, '..')
            || ! preg_match('/^\/brand\/[^?#]+\.[A-Za-z0-9]+$/', $path)) {
            return $path;
        }
        $hash = self::hash(substr($path, 1));
        if ($hash === null) {
            return $path;
        }
        $dot = strrpos($path, '.');

        return substr($path, 0, $dot).'.'.$hash.substr($path, $dot);
    }

    /** url() on every string of a nested array (branding, menu sections, event series). */
    public static function urls(mixed $data): mixed
    {
        if (is_string($data)) {
            return self::url($data);
        }
        if (is_array($data)) {
            return array_map(self::urls(...), $data);
        }

        return $data;
    }

    /** The relative public path behind a versioned one ("brand/x/logo.webp"), or null. */
    public static function unversioned(string $relative): ?string
    {
        if (! preg_match(self::VERSIONED, $relative, $m) || str_contains($relative, '..')) {
            return null;
        }
        $plain = $m[1].$m[3];

        return is_file(public_path($plain)) ? $plain : null;
    }

    /** Hash every file under public/brand/ and write the manifest. Returns the number of files. */
    public static function build(): int
    {
        $entries = [];
        $root = public_path('brand');
        if (is_dir($root)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile()) {
                    $rel = 'brand/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
                    $entries[$rel] = [$file->getSize(), $file->getMTime(), substr(md5_file($file->getPathname()), 0, 8)];
                }
            }
        }
        ksort($entries);
        $tmp = self::manifestPath().'.tmp';
        file_put_contents($tmp, '<?php return '.var_export($entries, true).";\n");
        rename($tmp, self::manifestPath());
        self::flush();

        return count($entries);
    }

    public static function flush(): void
    {
        self::$manifest = null;
        self::$memo = [];
    }

    private static function hash(string $relative): ?string
    {
        if (array_key_exists($relative, self::$memo)) {
            return self::$memo[$relative];
        }
        $file = public_path($relative);
        $stat = @stat($file);
        if ($stat === false || ! is_file($file)) {
            return self::$memo[$relative] = null;
        }
        if (self::$manifest === null) {
            $path = self::manifestPath();
            self::$manifest = is_file($path) ? (array) require $path : [];
        }
        [$size, $mtime, $hash] = self::$manifest[$relative] ?? [null, null, null];

        return self::$memo[$relative] = ($size === $stat['size'] && $mtime === $stat['mtime'])
            ? $hash
            : substr(md5_file($file), 0, 8);
    }
}
