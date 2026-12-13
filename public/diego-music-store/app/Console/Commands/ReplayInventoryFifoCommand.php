<?php

namespace App\Console\Commands;

use App\Actions\Inventory\ReplayInventoryFifoLayers;
use Illuminate\Console\Command;

class ReplayInventoryFifoCommand extends Command
{
    protected $signature = 'inventory:replay-fifo {--no-journals : Skip updating historical COGS journal entries}';

    protected $description = 'Replay historical stock movements chronologically to build FIFO layers and reconcile COGS.';

    public function handle(ReplayInventoryFifoLayers $replayer): int
    {
        $reconcileJournals = ! (bool) $this->option('no-journals');
        $result = $replayer->execute(reconcileJournals: $reconcileJournals);

        $this->info(sprintf(
            'FIFO replay complete: %d movements, %d layers created, %d allocations, %d sales adjusted, %d journals adjusted.',
            $result['movements_replayed'],
            $result['layers_created'],
            $result['allocations_created'],
            $result['sales_cogs_adjusted'],
            $result['journals_adjusted'],
        ));

        return self::SUCCESS;
    }
}

