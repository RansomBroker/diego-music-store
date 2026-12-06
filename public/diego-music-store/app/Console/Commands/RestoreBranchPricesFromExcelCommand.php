<?php

namespace App\Console\Commands;

use App\Actions\Product\RestoreBranchPricesFromExcel;
use Illuminate\Console\Command;

class RestoreBranchPricesFromExcelCommand extends Command
{
    protected $signature = 'products:restore-branch-prices-from-excel
        {branch_id : Target branch ID (e.g. 2 for SOFT GUITAR STORE)}
        {file : Path to the Excel/CSV file}
        {--dry-run : Preview changes without writing to the database}
        {--exclude-skus=SG-1862,DMS-P-D0708 : Comma-separated SKUs to exclude from restoration}';

    protected $description = 'Restore isolated product_branch_prices for a single branch from Excel/CSV without affecting other branches or historical transactions.';

    public function handle(RestoreBranchPricesFromExcel $action): int
    {
        $branchId = (int) $this->argument('branch_id');
        $file = (string) $this->argument('file');
        $dryRun = (bool) $this->option('dry-run');
        $excludeOption = (string) ($this->option('exclude-skus') ?? '');
        $excludeSkus = array_values(array_filter(array_map('trim', explode(',', $excludeOption))));

        $modeLabel = $dryRun ? 'DRY-RUN (no database writes)' : 'APPLY (writing to product_branch_prices)';
        $this->info("Running {$modeLabel} for branch #{$branchId} from {$file}");
        if ($excludeSkus !== []) {
            $this->line('Excluded SKUs: ' . implode(', ', $excludeSkus));
        }

        try {
            $result = $action->execute($branchId, $file, $dryRun, $excludeSkus);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Branch', 'Rows', 'Matched', 'Updated', 'Unchanged', 'Excluded', 'Unmatched'],
            [[
                "{$result['branch_name']} (#{$result['branch_id']})",
                $result['total_rows'],
                $result['matched'],
                $result['updated'],
                $result['unchanged'],
                $result['excluded'],
                $result['unmatched'],
            ]]
        );

        if ($result['excluded_items'] !== []) {
            $this->warn('Skipped (excluded by client rule):');
            $this->table(
                ['Master SKU', 'Excel SKU', 'Name'],
                array_map(fn ($i) => [$i['sku'], $i['excel_sku'], $i['name']], $result['excluded_items'])
            );
        }

        if ($result['changes'] !== []) {
            $preview = array_slice($result['changes'], 0, 25);
            $this->info('Sample changes (' . count($preview) . ' of ' . count($result['changes']) . '):');
            $this->table(
                ['SKU', 'Name', 'Old Price', 'New Price', 'Old Cost', 'New Cost', 'Old HPP', 'New HPP'],
                array_map(fn ($c) => [
                    $c['sku'],
                    mb_strimwidth((string) $c['name'], 0, 32, '...'),
                    number_format($c['old_price'], 0, ',', '.'),
                    number_format($c['new_price'], 0, ',', '.'),
                    number_format($c['old_cost'], 0, ',', '.'),
                    number_format($c['new_cost'], 0, ',', '.'),
                    number_format($c['old_hpp'], 0, ',', '.'),
                    number_format($c['new_hpp'], 0, ',', '.'),
                ], $preview)
            );
        }

        return self::SUCCESS;
    }
}
