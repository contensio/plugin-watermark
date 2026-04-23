<?php

/**
 * Media Watermark - Contensio plugin.
 * https://contensio.com
 *
 * @copyright   Copyright (c) 2026 Iosif Gabriel Chimilevschi
 * @license     https://www.gnu.org/licenses/agpl-3.0.txt  AGPL-3.0-or-later
 */

namespace Contensio\Watermark\Console\Commands;

use Contensio\Watermark\Support\Watermark;
use Contensio\Watermark\Support\WatermarkConfig;
use Illuminate\Console\Command;

class ApplyCommand extends Command
{
    protected $signature = 'contensio-watermark:apply {path : File or directory} {--recursive : Recurse into subdirectories} {--dry : Dry run, report only}';

    protected $description = 'Apply the configured watermark to a file or every matching image in a directory.';

    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if (!file_exists($path)) {
            $this->error('Path not found: ' . $path);
            return self::FAILURE;
        }

        $config = WatermarkConfig::all();
        if (! $config['enabled']) {
            $this->warn('Watermark is disabled in settings. Enable it first, or change settings before running.');
            return self::FAILURE;
        }

        $extensions = $config['extensions'];
        $dry        = (bool) $this->option('dry');

        if (is_file($path)) {
            return $this->processOne($path, $extensions, $dry) ? self::SUCCESS : self::FAILURE;
        }

        $files     = $this->collectFiles($path, (bool) $this->option('recursive'), $extensions);
        $processed = 0;
        $skipped   = 0;

        foreach ($files as $file) {
            if ($this->processOne($file, $extensions, $dry)) $processed++;
            else $skipped++;
        }

        $this->info('Processed: ' . $processed . ', Skipped: ' . $skipped);
        return self::SUCCESS;
    }

    protected function processOne(string $file, array $extensions, bool $dry): bool
    {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (! in_array($ext, $extensions, true)) {
            $this->line('  skip (ext):  ' . $file);
            return false;
        }

        if ($dry) {
            $this->line('  would apply: ' . $file);
            return true;
        }

        $ok = Watermark::apply($file);
        $this->line(($ok ? '  applied:     ' : '  skipped:     ') . $file);
        return $ok;
    }

    protected function collectFiles(string $dir, bool $recursive, array $extensions): array
    {
        $iter = $recursive
            ? new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS))
            : new \FilesystemIterator($dir, \FilesystemIterator::SKIP_DOTS);

        $out = [];
        foreach ($iter as $f) {
            if (! $f->isFile()) continue;
            $ext = strtolower($f->getExtension());
            if (in_array($ext, $extensions, true)) {
                $out[] = $f->getPathname();
            }
        }
        return $out;
    }
}
