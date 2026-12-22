<?php
namespace App\Core;

final class Upload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * Validate and store an uploaded image. Returns the path relative to /uploads, or null.
     * Re-encodes through GD when available (strips metadata and any embedded payload).
     */
    public static function image(array $file, string $folder = 'products', int $maxSide = 1400): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return null;
        }
        if ($file['size'] > 6 * 1024 * 1024) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return null;
        }
        $dir = dirname(__DIR__, 2) . '/public/uploads/' . $folder;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ext = self::TYPES[$mime];
        $name = date('Ym') . '-' . bin2hex(random_bytes(8));
        $dest = "$dir/$name.$ext";

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $scale = min(1, $maxSide / max($w, $h));
                $nw = max(1, (int)round($w * $scale));
                $nh = max(1, (int)round($h * $scale));
                $dst = imagecreatetruecolor($nw, $nh);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                $okSave = $ext === 'png' ? imagepng($dst, $dest, 6)
                    : ($ext === 'webp' && function_exists('imagewebp') ? imagewebp($dst, $dest, 84) : imagejpeg($dst, $dest, 86));
                imagedestroy($src);
                imagedestroy($dst);
                if ($okSave) {
                    return "$folder/$name.$ext";
                }
            }
        }
        return move_uploaded_file($file['tmp_name'], $dest) ? "$folder/$name.$ext" : null;
    }

    public static function delete(?string $path): void
    {
        if (!$path || strpos($path, '..') !== false || strpos($path, 'seed-') !== false) {
            return;
        }
        $f = dirname(__DIR__, 2) . '/public/uploads/' . $path;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}
