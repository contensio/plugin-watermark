<?php

use Contensio\Watermark\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix(config('contensio.route_prefix', 'account'))
    ->middleware(['web', 'contensio.auth', 'contensio.admin'])
    ->group(function () {
        Route::get('/settings/watermark',         [SettingsController::class, 'index'])  ->name('contensio-watermark.settings');
        Route::post('/settings/watermark',        [SettingsController::class, 'save'])   ->name('contensio-watermark.settings.save');
        Route::get('/settings/watermark/preview', [SettingsController::class, 'preview'])->name('contensio-watermark.preview');
    });
