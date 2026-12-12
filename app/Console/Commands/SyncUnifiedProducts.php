<?php

namespace App\Console\Commands;

use App\Services\UnifiedProductRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncUnifiedProducts extends Command
{
    protected $signature = 'products:sync-unified
        {--confirm-database= : Exact database name required for write mode}
        {--chunk=500 : Number of legacy rows processed per chunk}
        {--validate-only : Validate mappings without writing}';

    protected $description = 'Safely backfill and validate the additive unified product registry';

    public function handle(UnifiedProductRegistry $registry): int
    {
        $database = DB::connection()->getDatabaseName();

        if (app()->environment('production')) {
            $this->error('Unified product synchronization is disabled in production.');

            return self::FAILURE;
        }

        if ((string) $this->option('confirm-database') !== $database) {
            $this->error("Refusing to continue. Pass --confirm-database={$database} explicitly.");

            return self::FAILURE;
        }

        $result = $this->option('validate-only')
            ? $registry->validate()
            : $registry->sync(max((int) $this->option('chunk'), 1));

        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $validation = $this->option('validate-only') ? $result : $result['validation'];

        return ($validation['valid'] ?? false) ? self::SUCCESS : self::FAILURE;
    }
}
