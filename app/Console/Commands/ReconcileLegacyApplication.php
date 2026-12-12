<?php

namespace App\Console\Commands;

use App\Services\LegacyApplicationReconciliation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ReconcileLegacyApplication extends Command
{
    protected $signature = 'products:reconcile-legacy
        {--output= : Write the captured reconciliation JSON to this path}
        {--compare= : Compare the current capture with an earlier JSON file}';

    protected $description = 'Capture or compare read-only legacy product, inventory, financial, and report totals';

    public function handle(LegacyApplicationReconciliation $reconciliation): int
    {
        $current = $reconciliation->capture();
        $output = $this->option('output');

        if ($output) {
            $path = $this->absolutePath((string) $output);
            File::ensureDirectoryExists(dirname($path));
            File::put($path, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
            $this->info("Reconciliation written to {$path}");
        }

        if ($compare = $this->option('compare')) {
            $path = $this->absolutePath((string) $compare);
            if (! File::exists($path)) {
                $this->error("Comparison file not found: {$path}");

                return self::FAILURE;
            }

            $before = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
            $comparison = $reconciliation->compare($before, $current);
            $this->line(json_encode($comparison, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $comparison['matches'] ? self::SUCCESS : self::FAILURE;
        }

        if (! $output) {
            $this->line(json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        return self::SUCCESS;
    }

    private function absolutePath(string $path): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }
}
