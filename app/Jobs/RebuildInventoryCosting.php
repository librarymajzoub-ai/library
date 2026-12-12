<?php

namespace App\Jobs;

use App\Services\InventoryCostingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RebuildInventoryCosting implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 300;

    public function backoff(): array
    {
        return [5, 15, 30];
    }

    public function handle(InventoryCostingService $inventoryCosting): void
    {
        $inventoryCosting->rebuild();
    }
}
