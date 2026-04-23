<?php

/**
 * Media Watermark - Contensio plugin.
 * https://contensio.com
 *
 * @copyright   Copyright (c) 2026 Iosif Gabriel Chimilevschi
 * @license     https://www.gnu.org/licenses/agpl-3.0.txt  AGPL-3.0-or-later
 */

namespace Contensio\Watermark\Support;

use Illuminate\Support\Facades\Log;

/**
 * Applies a text or image watermark to a JPG/PNG/WebP file using PHP's
 * built-in GD extension. No external image libraries required.
 */
class Watermark
{
    /**
     * Apply the configured watermark to $inputPath. If $outputPath is null,
     * the file is overwritten in place. Returns true on success.
     */
    public static function apply(string $inputPath, ?string $outputPath = null): bool
    {
        $config = WatermarkConfig::all();

        if (! $config['enabled']) return false;
        if (! is_file($inputPath) || ! is_readable($inputPath)) return false;

        $ext = strtolower(pathinfo($inputPath, PATHINFO_EXTENSION));
        if (! in_array($ext, $config['extensions'], true)) return false;

        $info = @getimagesize($inputPath);
        if (!$info) return false;

        [$width, $height] = $info;
        if ($width  < (int) $config['min_width'])  return false;
        if ($height < (int) $config['min_height']) return false;

        $image = static::loadImage($inputPath, $info[2]);
        if (!$image) return false;

        try {
            if ($config['type'] === 'image' && $config['image_url']) {
                static::applyImageWatermark($image, $width, $height, $config);
            } else {
                static::applyTextWatermark($image, $width, $height, $config);
            }

            $outputPath = $outputPath ?: $inputPath;
            return static::saveImage($image, $outputPath, $info[2], $config);
        } catch (\Throwable $e) {
            Log::warning('Watermark: failed to process image', [
                'path'  => $inputPath,
                'error' => $e->getMessage(),
            ]);
            return false;
        } finally {
            if (is_object($image) || (function_exists('imagedestroy') && $image)) {
                @imagedestroy($image);
            }
        }
    }

    protected static function loadImage(string $path, int $type)
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
            default        => null,
        };
    }

    protected static function saveImage($image, string $path, int $type, array $config): bool
    {
        $dir = dirname($path);
        if (! is_dir($dir)) @mkdir($dir, 0755, true);

        return match ($type) {
            IMAGETYPE_JPEG => @imagejpeg($image, $path, (int) $config['jpeg_quality']),
            IMAGETYPE_PNG  => static::savePng($image, $path),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? @imagewebp($image, $path, (int) $config['jpeg_quality']) : false,
            default        => false,
        };
    }

    protected static function savePng($image, string $path): bool
    {
        imagesavealpha($image, true);
        return @imagepng($image, $path);
    }

    protected static function applyTextWatermark($image, int $width, int $height, array $config): void
    {
        $text = (string) $config['text'];
        if ($text === '') return;

        $fontSize = max(8, (int) $config['font_size']);
        $color    = static::hexToRgb($config['text_color']);
        $opacity  = (int) $config['opacity'];

        // GD built-in font for portability - no TTF required.
        // Use built-in font 5 (the largest) scaled up via a canvas.
        $font = 5;
        $charW = imagefontwidth($font);
        $charH = imagefontheight($font);

        $scale = max(1, (int) ceil($fontSize / $charH));
        $textW = strlen($text) * $charW * $scale;
        $textH = $charH * $scale;

        // Build a transparent canvas to draw text, then copy with alpha onto image.
        $canvas = imagecreatetruecolor($textW, $textH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $textW, $textH, $transparent);
        imagealphablending($canvas, true);

        $textColor = imagecolorallocate($canvas, $color['r'], $color['g'], $color['b']);

        // Draw text at 1x, then scale the canvas up.
        $temp = imagecreatetruecolor(strlen($text) * $charW, $charH);
        imagealphablending($temp, false);
        imagesavealpha($temp, true);
        $tempTransparent = imagecolorallocatealpha($temp, 0, 0, 0, 127);
        imagefilledrectangle($temp, 0, 0, strlen($text) * $charW, $charH, $tempTransparent);
        imagealphablending($temp, true);
        imagestring($temp, $font, 0, 0, $text, $textColor);

        imagecopyresampled($canvas, $temp, 0, 0, 0, 0, $textW, $textH, strlen($text) * $charW, $charH);
        imagedestroy($temp);

        static::stamp($image, $canvas, $width, $height, $textW, $textH, $config, $opacity);
        imagedestroy($canvas);
    }

    protected static function applyImageWatermark($image, int $width, int $height, array $config): void
    {
        $url = $config['image_url'];
        $tempPath = static::downloadToTemp($url);
        if (!$tempPath) return;

        try {
            $info = @getimagesize($tempPath);
            if (!$info) return;

            $wm = match ($info[2]) {
                IMAGETYPE_PNG  => @imagecreatefrompng($tempPath),
                IMAGETYPE_JPEG => @imagecreatefromjpeg($tempPath),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tempPath) : null,
                default        => null,
            };
            if (!$wm) return;

            imagealphablending($wm, true);
            imagesavealpha($wm, true);

            // Scale watermark to percent of image width.
            $targetW = (int) round($width * ($config['scale'] / 100));
            $ratio   = imagesx($wm) > 0 ? imagesy($wm) / imagesx($wm) : 1;
            $targetH = max(1, (int) round($targetW * $ratio));

            $scaled = imagecreatetruecolor($targetW, $targetH);
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            $t = imagecolorallocatealpha($scaled, 0, 0, 0, 127);
            imagefilledrectangle($scaled, 0, 0, $targetW, $targetH, $t);
            imagecopyresampled($scaled, $wm, 0, 0, 0, 0, $targetW, $targetH, imagesx($wm), imagesy($wm));
            imagedestroy($wm);

            static::stamp($image, $scaled, $width, $height, $targetW, $targetH, $config, (int) $config['opacity']);
            imagedestroy($scaled);
        } finally {
            @unlink($tempPath);
        }
    }

    protected static function stamp($image, $watermark, int $imgW, int $imgH, int $wmW, int $wmH, array $config, int $opacity): void
    {
        $margin   = (int) $config['margin'];
        $position = $config['position'];

        imagealphablending($image, true);

        if ($position === 'tiled') {
            for ($y = 0; $y < $imgH; $y += $wmH + 40) {
                for ($x = 0; $x < $imgW; $x += $wmW + 40) {
                    static::imagecopymergeAlpha($image, $watermark, $x, $y, 0, 0, $wmW, $wmH, $opacity);
                }
            }
            return;
        }

        [$x, $y] = static::resolveXY($position, $imgW, $imgH, $wmW, $wmH, $margin);
        static::imagecopymergeAlpha($image, $watermark, $x, $y, 0, 0, $wmW, $wmH, $opacity);
    }

    protected static function resolveXY(string $position, int $imgW, int $imgH, int $wmW, int $wmH, int $margin): array
    {
        return match ($position) {
            'top-left'      => [$margin, $margin],
            'top-center'    => [(int) (($imgW - $wmW) / 2), $margin],
            'top-right'     => [$imgW - $wmW - $margin, $margin],
            'middle-left'   => [$margin, (int) (($imgH - $wmH) / 2)],
            'center'        => [(int) (($imgW - $wmW) / 2), (int) (($imgH - $wmH) / 2)],
            'middle-right'  => [$imgW - $wmW - $margin, (int) (($imgH - $wmH) / 2)],
            'bottom-left'   => [$margin, $imgH - $wmH - $margin],
            'bottom-center' => [(int) (($imgW - $wmW) / 2), $imgH - $wmH - $margin],
            'bottom-right'  => [$imgW - $wmW - $margin, $imgH - $wmH - $margin],
            default         => [$imgW - $wmW - $margin, $imgH - $wmH - $margin],
        };
    }

    /**
     * imagecopymerge() does not preserve alpha channels on the source.
     * This function does a proper per-pixel alpha-aware blend using a
     * temporary true-color buffer, respecting the pct (opacity 0-100).
     */
    protected static function imagecopymergeAlpha($dst, $src, int $dstX, int $dstY, int $srcX, int $srcY, int $w, int $h, int $pct): void
    {
        $cut = imagecreatetruecolor($w, $h);
        imagealphablending($cut, false);
        imagesavealpha($cut, true);
        $transparent = imagecolorallocatealpha($cut, 0, 0, 0, 127);
        imagefilledrectangle($cut, 0, 0, $w, $h, $transparent);

        // Copy destination region
        imagecopy($cut, $dst, 0, 0, $dstX, $dstY, $w, $h);
        // Merge source onto the cut with the requested opacity
        imagecopymerge($cut, $src, 0, 0, $srcX, $srcY, $w, $h, $pct);
        // Paste back
        imagecopy($dst, $cut, $dstX, $dstY, 0, 0, $w, $h);

        imagedestroy($cut);
    }

    protected static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) return ['r' => 255, 'g' => 255, 'b' => 255];
        return [
            'r' => hexdec(substr($hex, 0, 2)),
            'g' => hexdec(substr($hex, 2, 2)),
            'b' => hexdec(substr($hex, 4, 2)),
        ];
    }

    protected static function downloadToTemp(string $url): ?string
    {
        // If it is a local file, reuse it directly.
        if (is_file($url)) return $url;

        if (! preg_match('#^https?://#i', $url)) return null;

        $tmp = tempnam(sys_get_temp_dir(), 'wm_');
        if (!$tmp) return null;

        $ctx  = stream_context_create(['http' => ['timeout' => 8, 'user_agent' => 'Contensio-Watermark/1.0']]);
        $data = @file_get_contents($url, false, $ctx);
        if ($data === false) { @unlink($tmp); return null; }

        file_put_contents($tmp, $data);
        return $tmp;
    }
}
