<?php

/**
 * Media Watermark - Contensio plugin.
 * https://contensio.com
 *
 * @copyright   Copyright (c) 2026 Iosif Gabriel Chimilevschi
 * @license     https://www.gnu.org/licenses/agpl-3.0.txt  AGPL-3.0-or-later
 */

namespace Contensio\Watermark;

use Contensio\Support\Hook;
use Contensio\Watermark\Console\Commands\ApplyCommand;
use Contensio\Watermark\Support\Watermark;
use Illuminate\Support\ServiceProvider;

class WatermarkServiceProvider extends ServiceProvider
{
    protected string $ns = 'contensio-watermark';

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', $this->ns);
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadTranslationsFrom(__DIR__ . '/../lang', $this->ns);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ApplyCommand::class,
            ]);
        }

        // Settings hub card
        Hook::add('contensio/admin/settings-cards', function () {
            return view($this->ns . '::partials.settings-hub-card')->render();
        });

        // Auto-apply on upload. Core fires this action with the absolute file
        // path; if it does not, no harm done - the plugin still works via
        // artisan or by calling Watermark::apply() directly.
        Hook::addAction('contensio/media/uploaded', function ($path) {
            if (is_string($path) && $path !== '') {
                Watermark::apply($path);
            }
        });
    }
}
