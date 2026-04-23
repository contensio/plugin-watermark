<?php

/**
 * Media Watermark - Contensio plugin.
 * https://contensio.com
 *
 * @copyright   Copyright (c) 2026 Iosif Gabriel Chimilevschi
 * @license     https://www.gnu.org/licenses/agpl-3.0.txt  AGPL-3.0-or-later
 */

namespace Contensio\Watermark\Support;

use Contensio\Models\Setting;

class WatermarkConfig
{
    public const POSITIONS = [
        'top-left', 'top-center', 'top-right',
        'middle-left', 'center', 'middle-right',
        'bottom-left', 'bottom-center', 'bottom-right',
        'tiled',
    ];

    protected static array $defaults = [
        'enabled'        => false,
        'type'           => 'text',
        'text'           => '(c) Your Company',
        'text_color'     => '#ffffff',
        'font_size'      => 28,
        'image_url'      => '',
        'opacity'        => 60,
        'scale'          => 20,
        'position'       => 'bottom-right',
        'margin'         => 24,
        'min_width'      => 400,
        'min_height'     => 300,
        'extensions'     => ['jpg', 'jpeg', 'png', 'webp'],
        'jpeg_quality'   => 90,
    ];

    public static function all(): array
    {
        try {
            $raw = Setting::where('module', 'watermark')
                ->where('setting_key', 'config')
                ->value('value');

            if ($raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $merged = array_merge(static::$defaults, $decoded);
                    if (isset($merged['extensions']) && !is_array($merged['extensions'])) {
                        $merged['extensions'] = static::$defaults['extensions'];
                    }
                    return $merged;
                }
            }
        } catch (\Throwable) {}

        return static::$defaults;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::all()[$key] ?? $default ?? (static::$defaults[$key] ?? null);
    }

    public static function save(array $values): void
    {
        $extensions = (array) ($values['extensions'] ?? static::$defaults['extensions']);
        $extensions = array_values(array_filter(array_map(
            fn ($e) => strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $e)),
            $extensions
        )));

        $stored = [
            'enabled'      => (bool) ($values['enabled'] ?? false),
            'type'         => in_array($values['type'] ?? 'text', ['text', 'image'], true) ? $values['type'] : 'text',
            'text'         => mb_substr(strip_tags(trim((string) ($values['text'] ?? ''))), 0, 200),
            'text_color'   => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($values['text_color'] ?? '#ffffff')) ? $values['text_color'] : '#ffffff',
            'font_size'    => max(8, min(200, (int) ($values['font_size'] ?? 28))),
            'image_url'    => trim((string) ($values['image_url'] ?? '')),
            'opacity'      => max(0, min(100, (int) ($values['opacity'] ?? 60))),
            'scale'        => max(1, min(100, (int) ($values['scale'] ?? 20))),
            'position'     => in_array($values['position'] ?? 'bottom-right', static::POSITIONS, true) ? $values['position'] : 'bottom-right',
            'margin'       => max(0, min(500, (int) ($values['margin'] ?? 24))),
            'min_width'    => max(0, (int) ($values['min_width']  ?? 400)),
            'min_height'   => max(0, (int) ($values['min_height'] ?? 300)),
            'extensions'   => $extensions ?: static::$defaults['extensions'],
            'jpeg_quality' => max(50, min(100, (int) ($values['jpeg_quality'] ?? 90))),
        ];

        Setting::updateOrCreate(
            ['module' => 'watermark', 'setting_key' => 'config'],
            ['value'  => json_encode($stored, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]
        );
    }
}
