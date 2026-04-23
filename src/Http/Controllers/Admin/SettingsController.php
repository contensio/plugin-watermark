<?php

/**
 * Media Watermark - Contensio plugin.
 * https://contensio.com
 *
 * @copyright   Copyright (c) 2026 Iosif Gabriel Chimilevschi
 * @license     https://www.gnu.org/licenses/agpl-3.0.txt  AGPL-3.0-or-later
 */

namespace Contensio\Watermark\Http\Controllers\Admin;

use Contensio\Watermark\Support\Watermark;
use Contensio\Watermark\Support\WatermarkConfig;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingsController extends Controller
{
    public function index()
    {
        $config    = WatermarkConfig::all();
        $positions = WatermarkConfig::POSITIONS;
        $gdOk      = extension_loaded('gd');

        return view('contensio-watermark::admin.settings', compact('config', 'positions', 'gdOk'));
    }

    public function save(Request $request)
    {
        $request->validate([
            'enabled'      => 'nullable|boolean',
            'type'         => 'required|in:text,image',
            'text'         => 'nullable|string|max:200',
            'text_color'   => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'font_size'    => 'required|integer|min:8|max:200',
            'image_url'    => 'nullable|url|max:500',
            'opacity'      => 'required|integer|min:0|max:100',
            'scale'        => 'required|integer|min:1|max:100',
            'position'     => 'required|in:' . implode(',', WatermarkConfig::POSITIONS),
            'margin'       => 'required|integer|min:0|max:500',
            'min_width'    => 'required|integer|min:0',
            'min_height'   => 'required|integer|min:0',
            'extensions'   => 'array',
            'extensions.*' => 'string|max:10',
            'jpeg_quality' => 'required|integer|min:50|max:100',
        ]);

        WatermarkConfig::save($request->all());

        return redirect()
            ->route('contensio-watermark.settings')
            ->with('success', __('contensio-watermark::contensio-watermark.flash.settings_saved'));
    }

    /**
     * Generate a live preview image showing the current settings applied
     * to a sample background.
     */
    public function preview()
    {
        if (! extension_loaded('gd')) {
            abort(503, 'GD extension not available');
        }

        $w = 800;
        $h = 450;

        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $r = 60  + (int) (140 * $y / $h);
            $g = 90  + (int) (80  * $y / $h);
            $b = 180 - (int) (100 * $y / $h);
            $color = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $w, $y, $color);
        }

        // Write to a temp file, apply watermark, stream back
        $tmp = tempnam(sys_get_temp_dir(), 'wmpv_') . '.jpg';
        imagejpeg($img, $tmp, 90);
        imagedestroy($img);

        // Bypass enabled/min_size gating for previews.
        $config = WatermarkConfig::all();
        $preview = $config;
        $preview['enabled']    = true;
        $preview['min_width']  = 0;
        $preview['min_height'] = 0;

        WatermarkConfig::save($preview);
        try {
            Watermark::apply($tmp);
        } finally {
            WatermarkConfig::save($config);
        }

        $data = @file_get_contents($tmp);
        @unlink($tmp);

        return response($data, 200, [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }
}
