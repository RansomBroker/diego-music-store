<?php

namespace App\Actions\Product;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\Inventory\RecordFifoLayer;
use App\Helpers\AccountHelper;
use App\Helpers\ProductHelper;
use App\Helpers\SpreadsheetImportHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Actions\Branch\EnsureBranchCoaAccounts;
use App\Actions\Branch\RegenerateBranchProductSkus;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Unit;
use Exception;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportProducts
{
    /**
     * Required headers for Product import.
     *
     * @var array<int, string>
     */
    public const REQUIRED_HEADERS = [
        'kode_barang',
        'nama_stok',
        'kategori_barang',
        'harga_beli',
        'netto',
        'disc',
        'het',
        'harga_jual',
        'jlh_stok',
    ];

    /**
     * Execute the import action directly on an array of row data (for batch progress bar).
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  int  $branchId
     * @param  int|null  $userId
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     *
     * @throws Exception
     */
    public function executeRows(array $rows, int $branchId, ?int $userId = null, ?string $hppSource = null): array
    {
        $branch = Branch::find($branchId);
        if (!$branch) {
            throw new Exception("Cabang dengan ID {$branchId} tidak ditemukan.");
        }

        // Product master is shared across branches; keep its generic inventory COA.
        // Branch-specific stock opening journals use Branch::inventory_account_id.
        $inventoryAccId = AccountHelper::findByCode('111401001', $branchId)?->id;
        $salesAccId = AccountHelper::findByCode('411101001', $branchId)?->id;
        $cogsAccId = AccountHelper::findByCode('511501001', $branchId)?->id;

        $defaultUnit = Unit::where('code', 'pcs')->first()
            ?: Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces', 'is_active' => true]);

        $importedCount = 0;
        $skippedCount = 0;
        $errors = [];
        $batchTotalValue = 0;
        $accounts = [
            'inventory' => $inventoryAccId,
            'sales' => $salesAccId,
            'cogs' => $cogsAccId,
        ];

        DB::transaction(function () use (
            $rows,
            $branch,
            $branchId,
            $hppSource,
            $defaultUnit,
            $accounts,
            &$importedCount,
            &$skippedCount,
            &$errors,
            &$batchTotalValue
        ) {
            foreach ($rows as $index => $row) {
                $rowNum = $row['_row_number'] ?? ($index + 2);
                try {
                    $outcome = $this->upsertImportedProductRow(
                        $row,
                        $rowNum,
                        $branch,
                        $branchId,
                        $hppSource,
                        $defaultUnit,
                        $accounts
                    );

                    if ($outcome['status'] === 'skipped_blank') {
                        continue;
                    }

                    $importedCount++;
                    $batchTotalValue += $outcome['value'];
                } catch (Exception $e) {
                    $skippedCount++;
                    $errors[] = str_starts_with($e->getMessage(), "Baris {$rowNum}:")
                        ? $e->getMessage()
                        : "Baris {$rowNum}: " . $e->getMessage();
                }
            }
        });

        if ($importedCount > 0 && ! empty($branch->sku_prefix)) {
            app(SyncSkuSequenceFromExisting::class)->execute(
                prefix: (string) $branch->sku_prefix,
                branchId: $branchId,
            );
        }

        return [
            'imported'    => $importedCount,
            'skipped'     => $skippedCount,
            'errors'      => $errors,
            'total_value' => $batchTotalValue,
        ];
    }

    /**
     * Record a balanced double-entry journal for initial stock.
     *
     * Debit: 111401001 - Persediaan Barang Dagang
     * Credit: 311101003 - Modal Pemilik (or 311201001 - Laba Ditahan)
     *
     * @param int $totalValue Total valuation of initial stock (Qty * HPP).
     * @param int $branchId Target branch for accounting attribution.
     * @param int|null $contraAccountId Specific equity account ID (Modal Disetor or Laba Ditahan).
     * @param int|null $userId User ID performing the action.
     * @param int $itemCount Count of product items imported.
     * @return JournalEntry|null
     * @throws Exception
     */
    public function recordInitialStockJournal(
        int $totalValue,
        int $branchId,
        ?int $contraAccountId = null,
        ?int $userId = null,
        int $itemCount = 0
    ): ?JournalEntry {
        if ($totalValue <= 0) {
            return null;
        }

        $branch = Branch::find($branchId);
        $branch = $branch ? $this->resolveBranchInventoryAccount($branch) : null;
        $inventoryAcc = $branch?->inventoryAccount;

        $contraAcc = $contraAccountId ? Account::find($contraAccountId) : null;
        if (!$contraAcc) {
            $contraAcc = AccountHelper::findByCode('311101003', $branchId)
                ?: Account::find(AccountHelper::resolveAccountId('311101003', 'MODAL PEMILIK', 'equity', $branchId));
        }

        if (!$inventoryAcc || !$contraAcc) {
            return null;
        }

        return DB::transaction(function () use ($totalValue, $branchId, $inventoryAcc, $contraAcc, $userId, $itemCount) {
            $journal = JournalEntry::create([
                'entry_no' => JournalEntry::generateEntryNo($branchId),
                'branch_id' => $branchId,
                'date' => now()->format('Y-m-d'),
                'description' => "Saldo Awal Persediaan dari Import Produk ({$itemCount} item)",
                'reference_type' => 'InitialStock',
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $userId,
                'created_by' => $userId,
            ]);

            // 1. Debit: Persediaan Barang Dagang (111401001)
            JournalItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $inventoryAcc->id,
                'debit' => $totalValue,
                'credit' => 0,
                'notes' => "Saldo awal persediaan ({$itemCount} item produk)",
            ]);

            // 2. Kredit: Modal Disetor / Laba Ditahan
            JournalItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $contraAcc->id,
                'debit' => 0,
                'credit' => $totalValue,
                'notes' => "Penyeimbang saldo awal persediaan ({$contraAcc->name})",
            ]);

            return $journal;
        });
    }

    /**
     * Resolve the posting inventory account for the target branch.
     *
     * Legacy imports used the generic 111401001 account. Re-link that legacy
     * default to a branch-specific account before importing stock.
     */
    private function resolveBranchInventoryAccount(Branch $branch): Branch
    {
        $branch->load('inventoryAccount');

        $account = $branch->inventoryAccount;
        $isLegacyGenericInventory = $account
            && (
                $account->code === '111401001'
                || mb_strtolower(trim($account->name)) === 'persediaan barang dagang'
            );

        if (!$account || $isLegacyGenericInventory) {
            if ($isLegacyGenericInventory) {
                $branch->inventory_account_id = null;
                $branch->save();
            }

            $branch = EnsureBranchCoaAccounts::execute($branch);
            $branch->load('inventoryAccount');
        }

        if (!$branch->inventoryAccount) {
            throw new Exception("Akun persediaan untuk cabang {$branch->name} belum dikonfigurasi.");
        }

        return $branch;
    }

    /**
     * Execute the import process from an Excel or CSV file.
     *
     * @param  string  $filePath  Absolute path to the uploaded Excel or CSV file.
     * @param  int  $branchId  Target branch ID for stocking the imported items.
     * @param  int|null  $userId  User ID who executed the import.
     * @return array{imported: int, updated: int, failed: int, errors: array<string>}
     *
     * @throws Exception
     */

    public function execute(string $filePath, int $branchId, ?int $userId = null, ?string $hppSource = null): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File import tidak ditemukan: {$filePath}");
        }

        $branch = Branch::find($branchId);
        if (!$branch) {
            throw new Exception("Cabang dengan ID {$branchId} tidak ditemukan.");
        }

        // 1. Resolve product-level default accounting accounts.
        // Product is shared across branches; opening-stock journals resolve the branch COA separately.
        $inventoryAccId = AccountHelper::findByCode('111401001', $branchId)?->id;
        $salesAccId = AccountHelper::findByCode('411101001', $branchId)?->id;
        $cogsAccId = AccountHelper::findByCode('511501001', $branchId)?->id;

        // 2. Resolve default unit
        $defaultUnit = Unit::where('code', 'pcs')->first()
            ?: Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces', 'is_active' => true]);

        // 3. Load spreadsheet data (with smart CSV/TSV delimiter detection)
        $spreadsheet = SpreadsheetImportHelper::loadSpreadsheet($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $rawRows = $worksheet->toArray(null, true, true, true);

        if (empty($rawRows)) {
            throw new Exception('File Excel/CSV tidak memiliki data untuk di-import.');
        }

        // 4. Locate and map header row
        $headerMap = null;
        $dataRows = [];

        foreach ($rawRows as $rowIndex => $row) {
            if ($headerMap === null) {
                $candidate = $this->parseHeaderRow($row);
                if ($candidate !== null) {
                    $headerMap = $candidate;
                    continue;
                }
            } else {
                // Ensure row is not completely empty
                $filtered = array_filter($row, fn ($val) => $val !== null && trim((string)$val) !== '');
                if (!empty($filtered)) {
                    $dataRows[$rowIndex] = $row;
                }
            }
        }

        if ($headerMap === null) {
            throw new Exception('Header kolom tidak dikenali. Pastikan kolom memuat KODE BARANG, NAMA STOK, dan HARGA JUAL.');
        }

        // 5. Process records within a database transaction
        $importedCount = 0;
        $updatedCount = 0;
        $failedCount = 0;
        $errors = [];
        $totalStockValue = 0;
        $accounts = [
            'inventory' => $inventoryAccId,
            'sales' => $salesAccId,
            'cogs' => $cogsAccId,
        ];
        $mapFieldToCanonical = [
            'sku' => 'kode_barang',
            'name' => 'nama_stok',
            'barcode_name' => 'nama_barcode',
            'category' => 'kategori_barang',
            'cost_price' => 'harga_beli',
            'netto' => 'netto',
            'discount' => 'disc',
            'het' => 'het',
            'price' => 'harga_jual',
            'stock' => 'jlh_stok',
        ];

        DB::transaction(function () use (
            $dataRows,
            $headerMap,
            $mapFieldToCanonical,
            $branch,
            $branchId,
            $hppSource,
            $defaultUnit,
            $accounts,
            &$importedCount,
            &$updatedCount,
            &$failedCount,
            &$errors,
            &$totalStockValue
        ) {
            foreach ($dataRows as $rowNumber => $row) {
                try {
                    $normalizedRow = [];
                    foreach ($mapFieldToCanonical as $field => $canonicalKey) {
                        if (isset($headerMap[$field])) {
                            $normalizedRow[$canonicalKey] = $row[$headerMap[$field]] ?? null;
                        }
                    }

                    $outcome = $this->upsertImportedProductRow(
                        $normalizedRow,
                        (int) $rowNumber,
                        $branch,
                        $branchId,
                        $hppSource,
                        $defaultUnit,
                        $accounts
                    );

                    if ($outcome['status'] === 'skipped_blank') {
                        continue;
                    }

                    if ($outcome['status'] === 'updated') {
                        $updatedCount++;
                    } else {
                        $importedCount++;
                    }

                    $totalStockValue += $outcome['value'];
                } catch (Exception $e) {
                    $failedCount++;
                    $errors[] = str_starts_with($e->getMessage(), "Baris {$rowNumber}:")
                        ? $e->getMessage()
                        : "Baris {$rowNumber}: " . $e->getMessage();
                }
            }
        });

        if ($importedCount > 0 || $updatedCount > 0) {
            app(SyncSkuSequenceFromExisting::class)->execute($branch);
        }

        $journal = null;
        if ($totalStockValue > 0) {
            $journal = $this->recordInitialStockJournal($totalStockValue, $branchId, null, $userId, $importedCount + $updatedCount);
        }

        return [
            'imported'         => $importedCount,
            'updated'          => $updatedCount,
            'failed'           => $failedCount,
            'errors'           => $errors,
            'total_value'      => $totalStockValue,
            'journal_entry_id' => $journal?->id,
            'journal_entry_no' => $journal?->entry_no,
        ];
    }

    /**
     * Upsert a single normalized product row and record physical branch stock when applicable.
     * Service/Ongkos categories are imported as non-inventory items with zero stock/journal valuation.
     *
     * @param  array<string, mixed>  $row
     * @param  array{inventory: ?int, sales: ?int, cogs: ?int}  $accounts
     * @return array{status: string, value: int}
     *
     * @throws Exception
     */
    protected function upsertImportedProductRow(
        array $row,
        int $rowNumber,
        Branch $branch,
        int $branchId,
        ?string $hppSource,
        Unit $defaultUnit,
        array $accounts
    ): array {
        $sku = trim((string) ($row['kode_barang'] ?? $row['sku'] ?? ''));
        $name = trim((string) ($row['nama_stok'] ?? $row['name'] ?? ''));
        $rawBarcodeName = trim((string) ($row['nama_barcode'] ?? $row['barcode_name'] ?? ''));
        $barcodeName = $rawBarcodeName !== '' ? mb_substr($rawBarcodeName, 0, 120) : null;

        if ($sku === '' && $name === '') {
            return ['status' => 'skipped_blank', 'value' => 0];
        }

        if ($sku === '') {
            $sku = ProductHelper::generateUniqueSku($branch->sku_prefix ?? null, $branchId);
        } else {
            $sku = $this->formatImportedSkuForBranch($sku, $branch);
        }

        if ($name === '') {
            throw new Exception("Baris {$rowNumber}: NAMA STOK tidak boleh kosong.");
        }

        $category = ! empty($row['kategori_barang'])
            ? trim((string) $row['kategori_barang'])
            : (! empty($row['category']) ? trim((string) $row['category']) : null);

        $isOngkosCategory = ($category !== null && stripos($category, 'ONGKOS') !== false)
            || stripos($name, 'ONGKOS') === 0;
        $productType = $isOngkosCategory ? 'service' : 'physical';
        if ($isOngkosCategory) {
            $category = 'Jasa/Service';
        }

        $costPrice = $this->sanitizeNumber($row['harga_beli'] ?? $row['cost_price'] ?? 0);
        $netto = $this->sanitizeNumber($row['netto'] ?? $row['hpp'] ?? 0);
        $price = $this->sanitizeNumber($row['harga_jual'] ?? $row['harga_jual_cash'] ?? $row['price'] ?? 0);

        if ($price === 0 && isset($row['het'])) {
            $price = $this->sanitizeNumber($row['het']);
        }

        if ($hppSource !== null && isset($row[$hppSource])) {
            $hpp = $this->sanitizeNumber($row[$hppSource]);
        } else {
            $hpp = $netto > 0 ? $netto : $costPrice;
        }
        $discountValue = $this->sanitizeNumber($row['disc'] ?? $row['discount'] ?? 0);

        $rawStock = (string) ($row['jlh_stok'] ?? $row['stock'] ?? '0');
        $parsedStock = $this->parseStockAndUnit($rawStock, $defaultUnit);
        $qty = $productType === 'service' ? 0 : $parsedStock['quantity'];
        $unitId = $parsedStock['unit_id'];

        $variant = ProductVariant::where('sku', $sku)->first();
        $matchedExistingByName = false;

        // If SKU does not exist yet, check if a product with the same name already exists in master/main branch.
        // If found, adopt the existing master/main branch SKU & variant instead of creating a duplicate.
        if (! $variant && $name !== '') {
            $normalizedName = mb_strtolower(trim($name));
            $existingProduct = Product::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                ->whereHas('variants')
                ->with(['variants' => fn ($q) => $q->orderBy('id')])
                ->orderBy('id')
                ->first();

            if ($existingProduct && $existingProduct->variants->isNotEmpty()) {
                $variant = $existingProduct->variants->first();
                $sku = $variant->sku;
                $matchedExistingByName = true;
            }
        }

        $stockValueDelta = 0;

        if ($variant) {
            $product = $variant->product;
            $existsInOtherBranch = ProductBranchStock::where('product_variant_id', $variant->id)
                ->where('branch_id', '!=', $branchId)
                ->exists()
                || ProductBranchPrice::where('product_variant_id', $variant->id)
                    ->where('branch_id', '!=', $branchId)
                    ->exists();

            // When matched by name OR when variant is already shared with another branch,
            // NEVER overwrite global product_variants pricing/cost/hpp columns (prevents cross-branch price leak).
            if (! $matchedExistingByName && ! $existsInOtherBranch) {
                $product->update([
                    'name' => $name,
                    'type' => $productType,
                    'category' => $category ?: $product->category,
                    'unit_id' => $unitId ?: $product->unit_id,
                ]);

                $barcode = $variant->barcode;
                if (empty($barcode) || $barcode === $sku) {
                    $barcode = ProductHelper::generateUniqueBarcode();
                }

                $variant->update([
                    'price' => $price > 0 ? $price : $variant->price,
                    'cost_price' => $costPrice > 0 ? $costPrice : $variant->cost_price,
                    'hpp' => $hpp > 0 ? $hpp : $variant->hpp,
                    'discount_value' => $discountValue,
                    'barcode' => $barcode,
                    'barcode_name' => $barcodeName ?? $variant->barcode_name,
                ]);
            } elseif (empty($product->category) && $category) {
                $product->update(['category' => $category]);
            }

            if ($barcodeName !== null && ($matchedExistingByName || $existsInOtherBranch) && blank($variant->barcode_name)) {
                $variant->update(['barcode_name' => $barcodeName]);
            }

            // Always persist isolated branch pricing for target branch
            $existingBranchPrice = ProductBranchPrice::where('product_variant_id', $variant->id)
                ->where('branch_id', $branchId)
                ->first();
            ProductBranchPrice::updateOrCreate(
                [
                    'product_variant_id' => $variant->id,
                    'branch_id' => $branchId,
                ],
                [
                    'price' => $price > 0 ? $price : ($existingBranchPrice ? (int) $existingBranchPrice->price : (int) $variant->price),
                    'cost_price' => $costPrice > 0 ? $costPrice : ($existingBranchPrice ? (int) $existingBranchPrice->cost_price : (int) $variant->cost_price),
                    'hpp' => $hpp > 0 ? $hpp : ($existingBranchPrice ? (int) $existingBranchPrice->hpp : (int) $variant->hpp),
                    'discount_value' => $discountValue,
                    'discount_type' => $existingBranchPrice?->discount_type ?: ($variant->discount_type ?: 'percent'),
                    'tax_value' => $existingBranchPrice ? (float) $existingBranchPrice->tax_value : (float) $variant->tax_value,
                    'tax_type' => $existingBranchPrice?->tax_type ?: ($variant->tax_type ?: 'percent'),
                ]
            );

            if ($productType === 'service') {
                ProductBranchStock::updateOrCreate([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $branchId,
                ], [
                    'stock' => 0,
                    'hpp' => 0,
                    'branch_sku' => $sku,
                    'branch_product_name' => $name,
                ]);

                return ['status' => 'updated', 'value' => 0];
            }

            $branchStock = ProductBranchStock::firstOrCreate([
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
            ], [
                'stock' => 0,
                'hpp' => $hpp,
                'branch_sku' => $sku,
                'branch_product_name' => $name,
            ]);

            $prevStock = $branchStock->stock;
            $branchStock->update([
                'stock' => $qty,
                'hpp' => $hpp > 0 ? $hpp : $branchStock->hpp,
                'branch_sku' => $sku,
                'branch_product_name' => $name,
            ]);

            $diff = $qty - $prevStock;
            if ($diff !== 0) {
                $mv = StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $branchId,
                    'type' => $diff > 0 ? 'in' : 'out',
                    'quantity' => abs($diff),
                    'original_quantity' => $prevStock,
                    'unit_id' => $unitId,
                    'unit_cost' => $hpp,
                    'hpp' => $hpp,
                    'reference_type' => 'InitialStock',
                    'reference_id' => $variant->id,
                ]);

                if ($diff > 0) {
                    app(RecordFifoLayer::class)->execute(
                        branchId: (int) $branchId,
                        variantId: (int) $variant->id,
                        qty: $diff,
                        unitCost: (int) $hpp,
                        sourceType: 'InitialStock',
                        sourceId: (int) $variant->id,
                        stockMovementId: (int) $mv->id,
                        receivedAt: now(),
                        stockBeforeAdd: (int) $prevStock,
                        fallbackExistingHpp: (int) $branchStock->hpp,
                        updatePricingTiers: false,
                        notes: 'Import produk (penambahan stok awal)',
                    );
                    $stockValueDelta = $diff * $hpp;
                } else {
                    app(ConsumeFifoLayers::class)->execute(
                        branchId: (int) $branchId,
                        variantId: (int) $variant->id,
                        qty: abs($diff),
                        fallbackUnitCost: (int) $hpp,
                        stockBeforeDeduction: (int) $prevStock,
                        stockMovement: $mv,
                    );
                }
            }

            return ['status' => 'updated', 'value' => $stockValueDelta];
        }

        $product = Product::create([
            'name' => $name,
            'type' => $productType,
            'category' => $category,
            'unit_id' => $unitId,
            'inventory_account_id' => $accounts['inventory'],
            'sales_account_id' => $accounts['sales'],
            'cogs_account_id' => $accounts['cogs'],
            'is_active' => true,
            'minimum_stock' => 0,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $sku,
            'barcode' => ProductHelper::generateUniqueBarcode(),
            'name' => null,
            'barcode_name' => $barcodeName,
            'price' => $price,
            'cost_price' => $costPrice,
            'hpp' => $hpp,
            'discount_value' => $discountValue,
            'discount_type' => 'percent',
            'tax_value' => 0,
            'tax_type' => 'percent',
            'is_active' => true,
        ]);

        ProductBranchPrice::updateOrCreate(
            [
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
            ],
            [
                'price' => $price,
                'cost_price' => $costPrice,
                'hpp' => $productType === 'service' ? 0 : $hpp,
                'discount_value' => $discountValue,
                'discount_type' => 'percent',
                'tax_value' => 0,
                'tax_type' => 'percent',
            ]
        );

        // Ongkos / Jasa items are registered in the target branch with zero stock/HPP and no InitialStock movement or journal valuation.
        if ($productType === 'service') {
            ProductBranchStock::updateOrCreate([
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
            ], [
                'stock' => 0,
                'hpp' => 0,
                'branch_sku' => $sku,
                'branch_product_name' => $name,
            ]);

            return ['status' => 'imported', 'value' => 0];
        }

        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchId,
            'stock' => $qty,
            'hpp' => $hpp,
            'branch_sku' => $sku,
            'branch_product_name' => $name,
        ]);

        if ($qty > 0) {
            $mv = StockMovement::create([
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
                'type' => 'in',
                'quantity' => $qty,
                'original_quantity' => 0,
                'unit_id' => $unitId,
                'unit_cost' => $hpp,
                'hpp' => $hpp,
                'reference_type' => 'InitialStock',
                'reference_id' => $variant->id,
            ]);

            app(RecordFifoLayer::class)->execute(
                branchId: (int) $branchId,
                variantId: (int) $variant->id,
                qty: (int) $qty,
                unitCost: (int) $hpp,
                sourceType: 'InitialStock',
                sourceId: (int) $variant->id,
                stockMovementId: (int) $mv->id,
                receivedAt: now(),
                stockBeforeAdd: 0,
                updatePricingTiers: false,
                notes: 'Import produk baru (stok awal)',
            );

            $stockValueDelta = $qty * $hpp;
        }

        return ['status' => 'imported', 'value' => $stockValueDelta];
    }

    /**
     * Format raw imported SKU using the target branch's sku_prefix:
     * - BRG1200 -> <PREFIX>-1200
     * - DG1200  -> <PREFIX>-D1200
     * - Already prefixed with any known branch prefix (e.g. SG-1200, DMS-P-1200) -> kept as-is.
     */
    protected function formatImportedSkuForBranch(string $rawSku, Branch $branch): string
    {
        $clean = strtoupper(trim($rawSku));
        if ($clean === '') {
            return '';
        }

        $branchPrefix = RegenerateBranchProductSkus::normalizePrefix((string) ($branch->sku_prefix ?? ''));
        if ($branchPrefix === '') {
            return $clean;
        }

        $knownPrefixes = Branch::query()
            ->whereNotNull('sku_prefix')
            ->where('sku_prefix', '!=', '')
            ->pluck('sku_prefix')
            ->map(fn ($p) => RegenerateBranchProductSkus::normalizePrefix((string) $p))
            ->filter()
            ->unique()
            ->values()
            ->all();

        foreach ($knownPrefixes as $known) {
            if (str_starts_with($clean, $known . '-')) {
                return $clean;
            }
        }

        return RegenerateBranchProductSkus::buildPrefixedSkuFromRaw($branchPrefix, $clean);
    }

    /**
     * Inspect a row to determine if it is the header row, and return the column letters mapping.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, string>|null
     */
    protected function parseHeaderRow(array $row): ?array
    {
        $canonicalToField = [
            'kode_barang' => 'sku',
            'nama_stok' => 'name',
            'nama_barcode' => 'barcode_name',
            'kategori_barang' => 'category',
            'harga_beli' => 'cost_price',
            'netto' => 'netto',
            'disc' => 'discount',
            'het' => 'het',
            'harga_jual' => 'price',
            'jlh_stok' => 'stock',
        ];

        $map = [];

        foreach ($row as $colLetter => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $resolved = SpreadsheetImportHelper::resolveHeaderForRequired($value, self::REQUIRED_HEADERS);
            if (isset($canonicalToField[$resolved])) {
                $field = $canonicalToField[$resolved];
                $map[$field] ??= $colLetter;
            }
        }

        // Must at least identify SKU and Name to be considered a valid header row
        if (isset($map['sku']) && isset($map['name'])) {
            return $map;
        }

        return null;
    }

    /**
     * Sanitize numeric values (floats, formatted Indonesian/US currency strings) and round decimals
     * (> 0.5 / >= 0.5 up, < 0.5 down).
     */
    protected function sanitizeNumber(mixed $value): int
    {
        if (is_numeric($value)) {
            return (int) round((float) $value, 0, PHP_ROUND_HALF_UP);
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return 0;
        }

        $numericChars = preg_replace('/[^\d.,-]/', '', $raw) ?? '';
        if ($numericChars === '' || $numericChars === '-') {
            return 0;
        }

        $dotCount = substr_count($numericChars, '.');
        $commaCount = substr_count($numericChars, ',');

        if ($dotCount > 0 && $commaCount > 0) {
            // Whichever separator appears last is the decimal separator
            $lastDot = strrpos($numericChars, '.');
            $lastComma = strrpos($numericChars, ',');
            if ($lastComma > $lastDot) {
                $floatStr = str_replace(',', '.', str_replace('.', '', $numericChars));
            } else {
                $floatStr = str_replace(',', '', $numericChars);
            }

            return (int) round((float) $floatStr, 0, PHP_ROUND_HALF_UP);
        }

        if ($commaCount === 1 && $dotCount === 0) {
            [$intPart, $decPart] = explode(',', $numericChars, 2);
            if (strlen($decPart) !== 3) {
                return (int) round((float) ($intPart . '.' . $decPart), 0, PHP_ROUND_HALF_UP);
            }

            // Exactly 3 digits after single comma (e.g. "383,000") is treated as thousands separator
            return (int) preg_replace('/[^0-9-]/', '', $numericChars);
        }

        if ($dotCount === 1 && $commaCount === 0) {
            [$intPart, $decPart] = explode('.', $numericChars, 2);
            if (strlen($decPart) !== 3) {
                return (int) round((float) $numericChars, 0, PHP_ROUND_HALF_UP);
            }

            // Exactly 3 digits after single dot in currency strings (e.g. "Rp 383.000") is thousands separator
            return (int) preg_replace('/[^0-9-]/', '', $numericChars);
        }

        $cleaned = preg_replace('/[^0-9-]/', '', $numericChars);

        return ($cleaned !== '' && $cleaned !== '-') ? (int) $cleaned : 0;
    }

    /**
     * Parse raw stock string (e.g. "5 Pcs" or "24") into numeric quantity and resolved unit ID.
     *
     * @return array{quantity: int, unit_id: int}
     */
    protected function parseStockAndUnit(string $rawStock, Unit $defaultUnit): array
    {
        $raw = trim($rawStock);

        preg_match('/(\d+)/', $raw, $matches);
        $quantity = isset($matches[1]) ? (int) $matches[1] : 0;

        $unitRaw = trim(preg_replace('/[0-9\.,]/', '', $raw) ?? '');
        $unitText = preg_match('/([a-zA-Z][a-zA-Z0-9\-\s]*)/', $unitRaw, $unitMatch)
            ? trim($unitMatch[1])
            : '';

        $unitId = $defaultUnit->id;

        if ($unitText !== '') {
            $matchedUnit = Unit::whereRaw('LOWER(code) = ?', [strtolower($unitText)])
                ->orWhereRaw('LOWER(name) = ?', [strtolower($unitText)])
                ->first();

            if ($matchedUnit) {
                $unitId = $matchedUnit->id;
            } else {
                $newUnit = Unit::create([
                    'name' => ucfirst(strtolower($unitText)),
                    'code' => strtolower($unitText),
                    'is_active' => true,
                ]);
                $unitId = $newUnit->id;
            }
        }

        return [
            'quantity' => $quantity,
            'unit_id' => $unitId,
        ];
    }
}
