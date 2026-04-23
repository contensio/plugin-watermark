<?php

return [

    'plugin_name'        => 'Media Watermark',
    'plugin_description' => 'Automatically watermark uploaded images.',

    'admin' => [
        'title'    => 'Media watermark',
        'subtitle' => 'Configure how uploaded images are watermarked.',
    ],

    'gd_missing' => 'The PHP GD extension is not available. This plugin will not work until GD is installed.',

    'form' => [
        'general_section'  => 'General',
        'text_section'     => 'Text watermark',
        'image_section'    => 'Image watermark',
        'placement_section'=> 'Placement',
        'filters_section'  => 'File filters',
        'output_section'   => 'Output quality',

        'enabled'        => 'Enable automatic watermarking on upload',
        'enabled_hint'   => 'When off, no files are modified automatically. You can still run the artisan command manually.',
        'type'           => 'Watermark type',
        'type_text'      => 'Text',
        'type_image'     => 'Image (PNG logo)',

        'text'           => 'Text content',
        'text_color'     => 'Text color',
        'font_size'      => 'Font size (px)',

        'image_url'      => 'Image URL',
        'image_url_hint' => 'PNG with transparency works best. Can be an absolute URL or a local path.',

        'opacity'        => 'Opacity (%)',
        'scale'          => 'Scale (% of image width)',
        'scale_hint'     => 'Only used for image watermarks. Determines how big the logo appears relative to the image.',
        'position'       => 'Position',
        'margin'         => 'Margin (px)',
        'margin_hint'    => 'Distance from the image edge. Not used for tiled.',

        'positions' => [
            'top-left'      => 'Top left',
            'top-center'    => 'Top center',
            'top-right'     => 'Top right',
            'middle-left'   => 'Middle left',
            'center'        => 'Center',
            'middle-right'  => 'Middle right',
            'bottom-left'   => 'Bottom left',
            'bottom-center' => 'Bottom center',
            'bottom-right'  => 'Bottom right',
            'tiled'         => 'Tiled',
        ],

        'min_width'      => 'Skip images narrower than (px)',
        'min_height'     => 'Skip images shorter than (px)',
        'extensions'     => 'File extensions to watermark',
        'extensions_hint'=> 'Only files matching these extensions are processed.',

        'jpeg_quality'   => 'JPEG / WebP output quality',
        'jpeg_quality_hint' => 'Higher values preserve more detail but produce larger files.',

        'preview_title'   => 'Live preview',
        'preview_hint'    => 'Save your settings to refresh this preview.',
        'preview_reload'  => 'Reload preview',

        'save'           => 'Save settings',
    ],

    'flash' => [
        'settings_saved' => 'Settings saved.',
    ],

    'card' => [
        'tagline' => 'Auto-watermark uploads. Text or logo, any corner.',
    ],

    'cli' => [
        'disabled_warn' => 'Watermark is disabled in settings.',
    ],
];
