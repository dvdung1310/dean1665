<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ProjectAttachment
{
    public static function isLink(string $path): bool
    {
        return Str::startsWith(strtolower($path), ['https://', 'http://']) || self::isUploadPath($path);
    }

    public static function isUploadPath(string $path): bool
    {
        return Str::startsWith($path, ['/upload/', '/uploads/']);
    }

    public static function validExistingImage(string $path): bool
    {
        if (!self::isUploadPath($path)) return false;

        $relative = rawurldecode(substr($path, strpos($path, '/', 1) + 1));
        if ($relative === '' || preg_match('/[\\\\\x00-\x1f<>:"|?*#]/', $relative)) return false;
        if (array_intersect(explode('/', $relative), ['', '.', '..'])) return false;

        $root = realpath(public_path('uploads'));
        $file = $root === false ? false : realpath($root.DIRECTORY_SEPARATOR.$relative);

        return $file !== false
            && str_starts_with($file, $root.DIRECTORY_SEPARATOR)
            && is_file($file)
            && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp', 'ico'], true)
            && @getimagesize($file) !== false;
    }

    public static function url(string $path, string $disk = 'public'): string
    {
        if (self::isUploadPath($path)) {
            $relative = rawurldecode(substr($path, strpos($path, '/', 1) + 1));
            return '/uploads/'.implode('/', array_map('rawurlencode', explode('/', $relative)));
        }
        if (self::isLink($path)) return $path;

        return $disk === 'public' ? '/storage/'.ltrim($path, '/') : Storage::disk($disk)->url($path);
    }

    public static function delete(string $disk, string $path): void
    {
        if ($disk !== 'external' && !self::isLink($path)) Storage::disk($disk)->delete($path);
    }

    public static function linkRecord(string $url, int $project, string $prefix = ''): array
    {
        $name = basename(rawurldecode(parse_url($url, PHP_URL_PATH) ?? '')) ?: (parse_url($url, PHP_URL_HOST) ?? 'Liên kết');

        return [
            'project_id' => $project,
            'name' => Str::limit($prefix.$name, 255, ''),
            'path' => $url,
            'disk' => 'external',
            'mime_type' => 'text/uri-list',
            'size' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
