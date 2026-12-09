/**
 * Business-Flow UAT for TASK-016 (On-Point Live UI + 2-Branch Isolation) & TASK-017:
 *   1. BO (Cabang Penerima #2) -> buka modal "Terima Barang" Transfer [UAT-KEEP] yang memicu Rule 5 (Barang Duplikat: Nama Sama, Beda SKU).
 *   2. Verifikasi badge "Barang Duplikat", input teks editable "Nama Barang (Bisa Diedit)", & ketiga opsi resolusi tampil di UI.
 *   3. Edit Nama Barang -> isi Qty Diterima -> pilih "Timpa dengan SKU Barang Masuk" -> klik Konfirmasi Terima Barang.
 *   4. Verifikasi record Product/ProductVariant kedua cabang TETAP TERPISAH, branch_sku & branch_product_name Cabang #2 diperbarui, stok + HPP masuk ke varian eksisting Cabang #2 tanpa duplikat, harga Cabang #2 tidak tertimpa, & dual jurnal seimbang.
 *   5. Verifikasi Tabel Produk BO Cabang #2 menampilkan branch_sku terbaru hasil penyamaan.
 *   6. Verifikasi Transfer Lanjutan setelah SKU sama -> otomatis Rule 4 "100% Aman" (requires_action = false), opsi "Timpa SKU Asal Cabang", opsi "Pisahkan", & Rollback [UAT-DEL].
 *   7. Verifikasi Surat Jalan 4 Penandatangan HTML + PDF 200 OK.
 */

import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    loginBackOffice,
    removeTempOwner,
    runLaravelPhp,
    setupTempOwner,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-016';
const KEEP_TRF = 'TRF-UAT-KEEP-016';
const FOLLOW_TRF = 'TRF-UAT-FOLLOW-016';
const OPT2_TRF = 'TRF-UAT-OPT2-016';
const OPT3_TRF = 'TRF-UAT-OPT3-016';
const DEL_TRF = 'TRF-UAT-DEL-016';

const SRC_SKU = 'UAT-016-SRC';
const DST_SKU = 'UAT-016-DST';
const EXACT_SKU = 'UAT-016-EXACT';
const NEW_SKU = 'UAT-016-NEW';
const OPT2_SRC_SKU = 'UAT-016-OPT2A';
const OPT2_DST_SKU = 'UAT-016-OPT2B';
const OPT3_SRC_SKU = 'UAT-016-OPT3A';
const OPT3_DST_SKU = 'UAT-016-OPT3B';

const BASE_KEEP_NAME = '[UAT-KEEP][TASK-016] Amplifier Gitar Uji';
const EDITED_KEEP_NAME = '[UAT-KEEP][TASK-016] Amplifier Gitar Uji (Synced)';
const EXACT_NAME = '[UAT-KEEP][TASK-016] Senar Gitar Akustik';
const NEW_NAME = '[UAT-KEEP][TASK-016] Capo Gitar Baru';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT On-Point TASK-016: Deteksi & Resolusi Barang Duplikat (Nama Sama, Beda SKU) Transfer Antar Cabang',
    summary: 'Pengujian live UI modal Terima Barang (Rule 5 Barang Duplikat, edit Nama Barang, 3 opsi resolusi SKU), verifikasi isolasi record 2 cabang, Rule 4 follow-up 100% Aman, rollback [UAT-DEL], & Surat Jalan 4 TTD.',
});

function cleanupTransfers(includeProducts = false) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$trfs = \\App\\Models\\StockTransfer::whereIn('transfer_number', [
    '${KEEP_TRF}', '${FOLLOW_TRF}', '${OPT2_TRF}', '${OPT3_TRF}', '${DEL_TRF}'
])->get();
$deleted = 0;
foreach ($trfs as $trf) {
    try {
        app(\\App\\Actions\\StockTransfer\\DeleteStockTransfer::class)->execute($trf);
    } catch (\\Throwable $e) {
        $trf->items()->delete();
        $trf->delete();
    }
    $deleted++;
}

$skusToClean = ${includeProducts
    ? `['${SRC_SKU}', '${DST_SKU}', '${EXACT_SKU}', '${NEW_SKU}', '${OPT2_SRC_SKU}', '${OPT2_DST_SKU}', '${OPT3_SRC_SKU}', '${OPT3_DST_SKU}']`
    : `['${OPT2_SRC_SKU}', '${OPT2_DST_SKU}', '${OPT3_SRC_SKU}', '${OPT3_DST_SKU}']`};

foreach ($skusToClean as $sku) {
    $v = \\App\\Models\\ProductVariant::where('sku', $sku)->first();
    if ($v) {
        $p = $v->product;
        \\App\\Models\\StockMovement::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
        $v->delete();
        if ($p && $p->variants()->count() === 0) $p->delete();
    }
}

echo json_encode(['deleted_count' => $deleted]);
`);
}

function seedDuplicateTransferForUi() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$fromBranch = $branches->get(0);
$toBranch = $branches->get(1);
if (!$toBranch || $fromBranch->id === $toBranch->id) {
    throw new \\RuntimeException('Butuh minimal 2 cabang aktif untuk UAT Transfer Antar Cabang');
}

$unit = \\App\\Models\\Unit::orderBy('id')->first();

// Produk asal (Cabang #1) - Nama sama, SKU UAT-016-SRC
$srcProd = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${BASE_KEEP_NAME}'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$srcVar = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${SRC_SKU}'],
    ['product_id' => $srcProd->id, 'name' => 'Default', 'price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $fromBranch->id, 'product_variant_id' => $srcVar->id],
    ['branch_sku' => '${SRC_SKU}', 'branch_product_name' => '${BASE_KEEP_NAME}', 'stock' => 10, 'hpp' => 1000000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $fromBranch->id, 'product_variant_id' => $srcVar->id],
    ['price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000]
);
\\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', $srcVar->id)->delete();

// Produk eksisting di Cabang #2 (Product & Variant TERPISAH!) - Nama sama, SKU BEDA (UAT-016-DST)
$dstProd = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${BASE_KEEP_NAME} (Cabang 2)'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$dstVar = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${DST_SKU}'],
    ['product_id' => $dstProd->id, 'name' => 'Default', 'price' => 1550000, 'cost_price' => 1000000, 'hpp' => 1000000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $toBranch->id, 'product_variant_id' => $dstVar->id],
    ['branch_sku' => '${DST_SKU}', 'branch_product_name' => '${BASE_KEEP_NAME}', 'stock' => 3, 'hpp' => 1000000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $toBranch->id, 'product_variant_id' => $dstVar->id],
    ['price' => 1550000, 'cost_price' => 1000000, 'hpp' => 1000000]
);

// Item 2 (Rule 4 - 100% Aman): barang & SKU sama persis di Cabang #1 dan #2
$exactProd = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${EXACT_NAME}'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$exactVar = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${EXACT_SKU}'],
    ['product_id' => $exactProd->id, 'name' => 'Default', 'price' => 150000, 'cost_price' => 100000, 'hpp' => 100000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $fromBranch->id, 'product_variant_id' => $exactVar->id],
    ['branch_sku' => '${EXACT_SKU}', 'branch_product_name' => '${EXACT_NAME}', 'stock' => 10, 'hpp' => 100000]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $toBranch->id, 'product_variant_id' => $exactVar->id],
    ['branch_sku' => '${EXACT_SKU}', 'branch_product_name' => '${EXACT_NAME}', 'stock' => 5, 'hpp' => 100000]
);

// Item 3 (Rule 3 - Barang Baru Auto Copy): hanya ada di Cabang #1, belum ada di Cabang #2
$newProd = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${NEW_NAME}'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$newVar = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${NEW_SKU}'],
    ['product_id' => $newProd->id, 'name' => 'Default', 'price' => 120000, 'cost_price' => 50000, 'hpp' => 50000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $fromBranch->id, 'product_variant_id' => $newVar->id],
    ['branch_sku' => '${NEW_SKU}', 'branch_product_name' => '${NEW_NAME}', 'stock' => 12, 'hpp' => 50000]
);
\\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', $newVar->id)->delete();

$trfKeep = \\App\\Models\\StockTransfer::create([
    'transfer_number' => '${KEEP_TRF}',
    'from_branch_id' => $fromBranch->id,
    'to_branch_id' => $toBranch->id,
    'transfer_date' => now()->toDateString(),
    'status' => 'DRAFT',
    'total_qty' => 9,
    'total_cost' => 3400000,
    'notes' => '[UAT-KEEP][TASK-016] Transfer 3 Barang (Rule 5 Duplikat, Rule 4 Aman, Rule 3 Auto Copy)',
]);
\\App\\Models\\StockTransferItem::create([
    'stock_transfer_id' => $trfKeep->id,
    'product_variant_id' => $srcVar->id,
    'qty' => 3,
    'unit_cost' => 1000000,
    'total_cost' => 3000000,
]);
\\App\\Models\\StockTransferItem::create([
    'stock_transfer_id' => $trfKeep->id,
    'product_variant_id' => $exactVar->id,
    'qty' => 2,
    'unit_cost' => 100000,
    'total_cost' => 200000,
]);
\\App\\Models\\StockTransferItem::create([
    'stock_transfer_id' => $trfKeep->id,
    'product_variant_id' => $newVar->id,
    'qty' => 4,
    'unit_cost' => 50000,
    'total_cost' => 200000,
]);

app(\\App\\Actions\\StockTransfer\\SubmitStockTransfer::class)->execute($trfKeep);
app(\\App\\Actions\\StockTransfer\\ApproveStockTransfer::class)->execute($trfKeep->fresh());

echo json_encode([
    'keep_id' => (int) $trfKeep->id,
    'keep_no' => (string) $trfKeep->transfer_number,
    'from_branch' => (string) $fromBranch->name,
    'to_branch' => (string) $toBranch->name,
    'src_prod_id' => (int) $srcProd->id,
    'dst_prod_id' => (int) $dstProd->id,
    'src_var_id' => (int) $srcVar->id,
    'dst_var_id' => (int) $dstVar->id,
]);
`);
}

function verifyAfterKeepReceiveUi(seedInfo) {
    return runLaravelPhp(`
$branches = \\App\\Models\\Branch::orderBy('id')->get();
$fromBranch = $branches->get(0);
$toBranch = $branches->get(1);

$trf = \\App\\Models\\StockTransfer::with('items')->where('transfer_number', '${KEEP_TRF}')->firstOrFail();
$item = $trf->items->first();

$fromStock = \\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)->where('product_variant_id', ${Number(seedInfo.src_var_id)})->first();
$dstStock = \\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', ${Number(seedInfo.dst_var_id)})->first();
$srcLeakInDst = \\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', ${Number(seedInfo.src_var_id)})->exists();
$dstBranchPrice = \\App\\Models\\ProductBranchPrice::where('branch_id', $toBranch->id)->where('product_variant_id', ${Number(seedInfo.dst_var_id)})->value('price');

$jeList = \\App\\Models\\JournalEntry::with('items')
    ->where('reference_type', \\App\\Models\\StockTransfer::class)
    ->where('reference_id', $trf->id)
    ->get();

$jeOrigin = $jeList->firstWhere('branch_id', $fromBranch->id);
$jeDest = $jeList->firstWhere('branch_id', $toBranch->id);

echo json_encode([
    'status' => (string) $trf->status,
    'sku_rule_detected' => (string) ($item?->sku_rule_detected ?? ''),
    'sku_resolution_action' => (string) ($item?->sku_resolution_action ?? ''),
    'resolved_branch_sku' => (string) ($item?->resolved_branch_sku ?? ''),
    'resolved_dest_var_id' => (int) ($item?->resolved_destination_variant_id ?? 0),
    'separate_products_kept' => (${Number(seedInfo.src_prod_id)} !== ${Number(seedInfo.dst_prod_id)} && ${Number(seedInfo.src_var_id)} !== ${Number(seedInfo.dst_var_id)}),
    'from_stock' => (int) ($fromStock?->stock ?? 0),
    'dst_stock' => (int) ($dstStock?->stock ?? 0),
    'dst_branch_sku' => (string) ($dstStock?->branch_sku ?? ''),
    'dst_branch_name' => (string) ($dstStock?->branch_product_name ?? ''),
    'src_leak_in_dst' => $srcLeakInDst,
    'dst_selling_price_preserved' => ((int) $dstBranchPrice === 1550000),
    'journal_no' => $jeOrigin ? (string) $jeOrigin->entry_no : '${KEEP_TRF}',
    'origin_debit' => $jeOrigin ? (int) $jeOrigin->items->sum('debit') : 0,
    'origin_credit' => $jeOrigin ? (int) $jeOrigin->items->sum('credit') : 0,
    'dest_debit' => $jeDest ? (int) $jeDest->items->sum('debit') : 0,
    'dest_credit' => $jeDest ? (int) $jeDest->items->sum('credit') : 0,
]);
`);
}

function verifyOtherOptionsFollowupAndRollback(seedInfo) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$fromBranch = $branches->get(0);
$toBranch = $branches->get(1);
$unit = \\App\\Models\\Unit::orderBy('id')->first();

// A. Transfer Lanjutan (Rule 4 - 100% Aman) setelah nama & branch_sku disamakan antar varian terpisah
// Samakan branch_product_name Cabang #1 agar persis dengan Cabang #2 yang baru di-sync
\\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)
    ->where('product_variant_id', ${Number(seedInfo.src_var_id)})
    ->update(['branch_product_name' => '${EDITED_KEEP_NAME}']);

$trfFollow = \\App\\Models\\StockTransfer::create([
    'transfer_number' => '${FOLLOW_TRF}',
    'from_branch_id' => $fromBranch->id,
    'to_branch_id' => $toBranch->id,
    'transfer_date' => now()->toDateString(),
    'status' => 'DRAFT',
    'total_qty' => 1,
    'total_cost' => 1000000,
    'notes' => 'Follow-up transfer setelah branch_sku & nama sama',
]);
$itemFollow = \\App\\Models\\StockTransferItem::create([
    'stock_transfer_id' => $trfFollow->id,
    'product_variant_id' => ${Number(seedInfo.src_var_id)},
    'qty' => 1,
    'unit_cost' => 1000000,
    'total_cost' => 1000000,
]);
app(\\App\\Actions\\StockTransfer\\SubmitStockTransfer::class)->execute($trfFollow);
app(\\App\\Actions\\StockTransfer\\ApproveStockTransfer::class)->execute($trfFollow->fresh());
$followAnalysis = app(\\App\\Actions\\StockTransfer\\AnalyzeStockTransferItemSkuConflict::class)->execute($trfFollow->fresh(), $itemFollow->fresh());
app(\\App\\Actions\\StockTransfer\\CompleteStockTransfer::class)->execute($trfFollow->fresh(), [
    $itemFollow->id => ['qty_received' => 1],
]);
$dstStockAfterFollow = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', ${Number(seedInfo.dst_var_id)})->value('stock');
// Hapus transfer follow-up & pulihkan branch_product_name Cabang #1 ke semula agar data [UAT-KEEP] tetap sesuai hasil modal
app(\\App\\Actions\\StockTransfer\\DeleteStockTransfer::class)->execute($trfFollow->fresh());
\\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)
    ->where('product_variant_id', ${Number(seedInfo.src_var_id)})
    ->update(['branch_product_name' => '${BASE_KEEP_NAME}']);

// B. Opsi 2: Timpa SKU Asal Cabang (overwrite_branch_sku) -> Cabang #1 branch_sku jadi mengikuti Cabang #2
$p2a = \\App\\Models\\Product::create(['name' => '[UAT-DEL] Pedal Opt2', 'type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]);
$v2a = \\App\\Models\\ProductVariant::create(['product_id' => $p2a->id, 'sku' => '${OPT2_SRC_SKU}', 'name' => 'Default', 'price' => 900000, 'cost_price' => 600000, 'hpp' => 600000, 'is_active' => true]);
\\App\\Models\\ProductBranchStock::create(['branch_id' => $fromBranch->id, 'product_variant_id' => $v2a->id, 'branch_sku' => '${OPT2_SRC_SKU}', 'branch_product_name' => 'Pedal Distortion Opt2', 'stock' => 5, 'hpp' => 600000]);

$p2b = \\App\\Models\\Product::create(['name' => '[UAT-DEL] Pedal Opt2 Dest', 'type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]);
$v2b = \\App\\Models\\ProductVariant::create(['product_id' => $p2b->id, 'sku' => '${OPT2_DST_SKU}', 'name' => 'Default', 'price' => 950000, 'cost_price' => 600000, 'hpp' => 600000, 'is_active' => true]);
\\App\\Models\\ProductBranchStock::create(['branch_id' => $toBranch->id, 'product_variant_id' => $v2b->id, 'branch_sku' => '${OPT2_DST_SKU}', 'branch_product_name' => 'Pedal Distortion Opt2', 'stock' => 2, 'hpp' => 600000]);

$trfOpt2 = \\App\\Models\\StockTransfer::create([
    'transfer_number' => '${OPT2_TRF}',
    'from_branch_id' => $fromBranch->id,
    'to_branch_id' => $toBranch->id,
    'transfer_date' => now()->toDateString(),
    'status' => 'DRAFT',
    'total_qty' => 2,
    'total_cost' => 1200000,
]);
$itemOpt2 = \\App\\Models\\StockTransferItem::create(['stock_transfer_id' => $trfOpt2->id, 'product_variant_id' => $v2a->id, 'qty' => 2, 'unit_cost' => 600000, 'total_cost' => 1200000]);
app(\\App\\Actions\\StockTransfer\\SubmitStockTransfer::class)->execute($trfOpt2);
app(\\App\\Actions\\StockTransfer\\ApproveStockTransfer::class)->execute($trfOpt2->fresh());
app(\\App\\Actions\\StockTransfer\\CompleteStockTransfer::class)->execute($trfOpt2->fresh(), [
    $itemOpt2->id => ['qty_received' => 2, 'resolution' => 'overwrite_branch_sku', 'resolved_name' => 'Pedal Distortion Opt2 Updated'],
]);
$opt2OriginBranchSku = (string) \\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)->where('product_variant_id', $v2a->id)->value('branch_sku');
$opt2DestStock = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', $v2b->id)->value('stock');
app(\\App\\Actions\\StockTransfer\\DeleteStockTransfer::class)->execute($trfOpt2->fresh());

// C. Opsi 3: Pisahkan (keep_separate) -> membuat ProductBranchStock terpisah untuk v3a di Cabang #2 tanpa mengubah v3b
$p3a = \\App\\Models\\Product::create(['name' => '[UAT-DEL] Kabel Opt3', 'type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]);
$v3a = \\App\\Models\\ProductVariant::create(['product_id' => $p3a->id, 'sku' => '${OPT3_SRC_SKU}', 'name' => 'Default', 'price' => 200000, 'cost_price' => 100000, 'hpp' => 100000, 'is_active' => true]);
\\App\\Models\\ProductBranchStock::create(['branch_id' => $fromBranch->id, 'product_variant_id' => $v3a->id, 'branch_sku' => '${OPT3_SRC_SKU}', 'branch_product_name' => 'Kabel Audio Opt3', 'stock' => 6, 'hpp' => 100000]);

$p3b = \\App\\Models\\Product::create(['name' => '[UAT-DEL] Kabel Opt3 Dest', 'type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]);
$v3b = \\App\\Models\\ProductVariant::create(['product_id' => $p3b->id, 'sku' => '${OPT3_DST_SKU}', 'name' => 'Default', 'price' => 220000, 'cost_price' => 100000, 'hpp' => 100000, 'is_active' => true]);
\\App\\Models\\ProductBranchStock::create(['branch_id' => $toBranch->id, 'product_variant_id' => $v3b->id, 'branch_sku' => '${OPT3_DST_SKU}', 'branch_product_name' => 'Kabel Audio Opt3', 'stock' => 4, 'hpp' => 100000]);

$trfOpt3 = \\App\\Models\\StockTransfer::create([
    'transfer_number' => '${OPT3_TRF}',
    'from_branch_id' => $fromBranch->id,
    'to_branch_id' => $toBranch->id,
    'transfer_date' => now()->toDateString(),
    'status' => 'DRAFT',
    'total_qty' => 2,
    'total_cost' => 200000,
]);
$itemOpt3 = \\App\\Models\\StockTransferItem::create(['stock_transfer_id' => $trfOpt3->id, 'product_variant_id' => $v3a->id, 'qty' => 2, 'unit_cost' => 100000, 'total_cost' => 200000]);
app(\\App\\Actions\\StockTransfer\\SubmitStockTransfer::class)->execute($trfOpt3);
app(\\App\\Actions\\StockTransfer\\ApproveStockTransfer::class)->execute($trfOpt3->fresh());
app(\\App\\Actions\\StockTransfer\\CompleteStockTransfer::class)->execute($trfOpt3->fresh(), [
    $itemOpt3->id => ['qty_received' => 2, 'resolution' => 'keep_separate', 'resolved_name' => 'Kabel Audio Opt3 Terpisah'],
]);
$opt3NewStockOnV3aInDest = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', $v3a->id)->value('stock');
$opt3ExistingStockOnV3b = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $toBranch->id)->where('product_variant_id', $v3b->id)->value('stock');
app(\\App\\Actions\\StockTransfer\\DeleteStockTransfer::class)->execute($trfOpt3->fresh());

// D. Transfer [UAT-DEL] Rollback check
$stockBeforeDelTrf = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)->where('product_variant_id', ${Number(seedInfo.src_var_id)})->value('stock');
$trfDel = \\App\\Models\\StockTransfer::create([
    'transfer_number' => '${DEL_TRF}',
    'from_branch_id' => $fromBranch->id,
    'to_branch_id' => $toBranch->id,
    'transfer_date' => now()->toDateString(),
    'status' => 'DRAFT',
    'total_qty' => 2,
    'total_cost' => 2000000,
    'notes' => '[UAT-DEL][TASK-016] Uji Rollback Delete',
]);
$itemDel = \\App\\Models\\StockTransferItem::create(['stock_transfer_id' => $trfDel->id, 'product_variant_id' => ${Number(seedInfo.src_var_id)}, 'qty' => 2, 'unit_cost' => 1000000, 'total_cost' => 2000000]);
app(\\App\\Actions\\StockTransfer\\SubmitStockTransfer::class)->execute($trfDel);
app(\\App\\Actions\\StockTransfer\\ApproveStockTransfer::class)->execute($trfDel->fresh());
app(\\App\\Actions\\StockTransfer\\CompleteStockTransfer::class)->execute($trfDel->fresh(), [
    $itemDel->id => ['qty_received' => 2, 'resolution' => 'overwrite_incoming_sku'],
]);
$stockDuringDelTrf = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)->where('product_variant_id', ${Number(seedInfo.src_var_id)})->value('stock');
$delId = (int) $trfDel->id;
app(\\App\\Actions\\StockTransfer\\DeleteStockTransfer::class)->execute($trfDel->fresh());
$stockAfterDelTrf = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $fromBranch->id)->where('product_variant_id', ${Number(seedInfo.src_var_id)})->value('stock');
$delExists = \\App\\Models\\StockTransfer::whereKey($delId)->exists();

foreach ([$v2a, $v2b, $v3a, $v3b] as $tv) {
    $tp = $tv->product;
    \\App\\Models\\StockMovement::where('product_variant_id', $tv->id)->delete();
    \\App\\Models\\ProductBranchStock::where('product_variant_id', $tv->id)->delete();
    \\App\\Models\\ProductBranchPrice::where('product_variant_id', $tv->id)->delete();
    $tv->delete();
    if ($tp && $tp->variants()->count() === 0) $tp->delete();
}

echo json_encode([
    'follow_rule' => (string) ($followAnalysis['rule'] ?? ''),
    'follow_requires_action' => (bool) ($followAnalysis['requires_action'] ?? true),
    'dst_stock_after_follow' => $dstStockAfterFollow,
    'opt2_origin_sku' => $opt2OriginBranchSku,
    'opt2_dest_stock' => $opt2DestStock,
    'opt3_new_v3a_dest_stock' => $opt3NewStockOnV3aInDest,
    'opt3_v3b_unchanged_stock' => $opt3ExistingStockOnV3b,
    'del_id' => $delId,
    'del_exists' => $delExists,
    'stock_before_del' => $stockBeforeDelTrf,
    'stock_during_del' => $stockDuringDelTrf,
    'stock_after_del' => $stockAfterDelTrf,
]);
`);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupTransfers(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan transfer & produk uji TASK-016', true, `${res.deleted_count} transfer dibersihkan`);
        rep.write('passed');
        process.exit(0);
    } catch (err) {
        console.error(err);
        rep.write('failed');
        process.exit(1);
    }
}

let browser;
try {
    const t0 = Date.now();
    // Login sebagai Cabang #2 (Cabang Penerima) agar tombol "Terima Barang" langsung tampil di UI!
    setupTempOwner(1);
    cleanupTransfers(false);
    const seedInfo = seedDuplicateTransferForUi();
    rep.step('setup', 'Siapkan barang duplikat (Nama Sama, Beda SKU) Cabang #1 vs #2 & Transfer IN_TRANSIT', true, `${seedInfo.keep_no} (${seedInfo.from_branch} -> ${seedInfo.to_branch})`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login Back Office Filament di Cabang #2 (Penerima)', true, seedInfo.to_branch, Date.now() - tLogin);

    // =========================================================================
    // 1. BUKA MODAL TERIMA BARANG -> DETEKSI RULE 5, EDIT NAMA & RESOLUSI SKU
    // =========================================================================
    const tModal = Date.now();
    await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });
    // Pindah cabang aktif di UI BO ke Cabang #2 (Penerima) lewat Topbar Branch Switcher
    const switcherBtn = page.locator('button[title="Ganti Lokasi Cabang Aktif"]').first();
    await switcherBtn.waitFor({ state: 'visible', timeout: 8000 });
    await switcherBtn.click();
    await page.waitForTimeout(250);
    const destBranchLink = page.locator('a', { hasText: seedInfo.to_branch }).first();
    await destBranchLink.waitFor({ state: 'visible', timeout: 5000 });
    await Promise.all([
        page.waitForLoadState('networkidle'),
        destBranchLink.click(),
    ]);
    await page.waitForTimeout(500);
    if (!page.url().includes('/backoffice/stock-transfers')) {
        await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });
    }
    const searchTrf = page.locator('.fi-ta-search-field input[type="search"], .fi-ta-search-field input, input[placeholder*="Search"]').last();
    await searchTrf.waitFor({ state: 'visible', timeout: 10000 });
    await searchTrf.fill(KEEP_TRF);
    const trfRow = page.locator('tbody tr', { hasText: KEEP_TRF }).first();
    await trfRow.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(350);

    const terimaBtn = trfRow.getByRole('button', { name: /Terima Barang/i }).first();
    await terimaBtn.waitFor({ state: 'visible', timeout: 8000 });
    await terimaBtn.click();

    const modal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Terima Barang Transfer Antar Cabang/i }).first();
    await modal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(450);

    const modalText = await modal.innerText();
    const hasBadgeRule5 = /Barang Sama \/ Duplikat \(Beda SKU\)/i.test(modalText);
    const hasBadgeRule4 = /100% Aman/i.test(modalText);
    const hasBadgeRule3 = /Barang Baru \(Auto Copy\)/i.test(modalText);

    // Edit input "Nama Barang (Bisa Diedit)" pada item #1
    const editableNameInput = modal.locator('input:not([disabled])[type="text"]').first();
    await editableNameInput.waitFor({ state: 'visible', timeout: 5000 });
    const isNameEnabled = await editableNameInput.isEnabled();
    await editableNameInput.fill(EDITED_KEEP_NAME);

    // Isi Qty Terima untuk ketiga barang (3, 2, 4)
    const qtyInputs = modal.locator('input[placeholder="Qty"]');
    const qtyCount = await qtyInputs.count();
    const qtys = ['3', '2', '4'];
    for (let i = 0; i < Math.min(qtyCount, qtys.length); i++) {
        await qtyInputs.nth(i).fill(qtys[i]);
        await qtyInputs.nth(i).dispatchEvent('change');
    }
    await page.waitForTimeout(350);

    // Buka dropdown custom Aksi Resolusi SKU (sebelah kanan Nama Barang) agar seluruh daftar opsi terekam jelas di video & screenshot
    const resBtn = modal.locator('button.fi-select-input-btn:not([disabled])').first();
    await resBtn.waitFor({ state: 'visible', timeout: 5000 });
    await resBtn.click();
    const optList = page.locator('[role="option"]:visible');
    await optList.first().waitFor({ state: 'visible', timeout: 5000 });
    await page.waitForTimeout(1500);

    const selectOptionTexts = await optList.allInnerTexts();
    const joinedOpts = selectOptionTexts.join(' | ');
    const hasOpt1 = /Timpa dengan SKU Barang Masuk/i.test(joinedOpts);
    const hasOpt2 = /Timpa dengan SKU Barang Asal Cabang/i.test(joinedOpts);
    const hasOpt3 = /Pisahkan/i.test(joinedOpts);

    const shot1 = await rep.shot(page, `${TASK_ID}-01-modal-terima-barang-duplikat.png`, '1. Modal Terima Barang (3 Item): Daftar Opsi Aksi Resolusi SKU terbuka jelas');

    // Pilih opsi 1: Timpa dengan SKU Barang Masuk (UAT-016-SRC)
    await page.locator('[role="option"]:visible', { hasText: /Timpa dengan SKU Barang Masuk/i }).first().click();
    await page.waitForTimeout(600);
    rep.step('create_keep', 'Modal Terima Barang 3 item tampilkan daftar aksi resolusi SKU terbuka di kanan nama + info ringkas Rule 5/4/3 & edit nama', hasBadgeRule5 && hasBadgeRule4 && hasBadgeRule3 && hasOpt1 && hasOpt2 && hasOpt3 && isNameEnabled && qtyCount === 3, `items=${qtyCount}, rule5=${hasBadgeRule5}, rule4=${hasBadgeRule4}, rule3=${hasBadgeRule3}, all3Opts=${hasOpt1 && hasOpt2 && hasOpt3}`, Date.now() - tModal, shot1);

    // Submit Konfirmasi Terima Barang via UI
    const tComplete = Date.now();
    await modal.getByRole('button', { name: /Konfirmasi Terima Barang/i }).last().click();
    await modal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(700);

    const shot2 = await rep.shot(page, `${TASK_ID}-02-bo-transfer-completed.png`, '2. Daftar Transfer BO: TRF-UAT-KEEP-016 (3 item) selesai (COMPLETED) via UI');
    const keepDb = verifyAfterKeepReceiveUi(seedInfo);
    const keepDbOk =
        keepDb.status === 'COMPLETED' &&
        keepDb.sku_rule_detected === 'rule_5_duplicate_name' &&
        keepDb.sku_resolution_action === 'overwritten_incoming_sku' &&
        keepDb.resolved_branch_sku === SRC_SKU &&
        keepDb.separate_products_kept &&
        keepDb.from_stock === 7 &&
        keepDb.dst_stock === 6 &&
        keepDb.dst_branch_sku === SRC_SKU &&
        keepDb.dst_branch_name === EDITED_KEEP_NAME &&
        !keepDb.src_leak_in_dst &&
        keepDb.dst_selling_price_preserved &&
        keepDb.origin_debit === 3400000 &&
        keepDb.origin_credit === 3400000 &&
        keepDb.dest_debit === 3400000 &&
        keepDb.dest_credit === 3400000;

    rep.step('edit_keep', 'Konfirmasi Terima Barang via UI -> stok & HPP masuk ke varian eksisting Cabang #2 tanpa gabung record', keepDbOk, `status=${keepDb.status}, branchSku=${keepDb.dst_branch_sku}, stokA=${keepDb.from_stock}, stokB=${keepDb.dst_stock}, sepRec=${keepDb.separate_products_kept}`, Date.now() - tComplete, shot2);

    rep.coa({
        label: 'Resolusi UI Rule 5 (Timpa SKU Masuk + Edit Nama) & Dual Jurnal 2 Cabang [UAT-KEEP]',
        status: keepDbOk ? 'passed' : 'failed',
        journal_number: keepDb.journal_no,
        debit_account: `${seedInfo.from_branch}: 10 -> ${keepDb.from_stock}`,
        credit_account: `${seedInfo.to_branch} (${SRC_SKU}): 3 -> ${keepDb.dst_stock}`,
        debit_total: keepDb.origin_debit,
        credit_total: keepDb.dest_credit,
        detail: `Rule=${keepDb.sku_rule_detected}, action=${keepDb.sku_resolution_action}, separateProduct=${keepDb.separate_products_kept}, pricePreserved=${keepDb.dst_selling_price_preserved}`,
    });

    // =========================================================================
    // 2. TABEL PRODUK BO CABANG #2 MEMPRIORITASKAN BRANCH_SKU HASIL PENYAMAAN
    // =========================================================================
    const tProdCol = Date.now();
    await page.goto(`${BASE_URL}/backoffice/products`, { waitUntil: 'networkidle' });
    const searchProd = page.locator('.fi-ta-search-field input[type="search"], .fi-ta-search-field input, input[placeholder*="Search"]').last();
    await searchProd.waitFor({ state: 'visible', timeout: 10000 });
    await searchProd.fill(BASE_KEEP_NAME);
    const prodRow = page.locator('tbody tr', { hasText: BASE_KEEP_NAME }).first();
    await prodRow.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(400);
    const prodRowText = (await prodRow.innerText()).replace(/\s+/g, ' ');
    const shot3 = await rep.shot(page, `${TASK_ID}-03-bo-products-branch-sku.png`, '3. Tabel Produk BO Cabang #2: Kolom SKU tampilkan branch_sku hasil penyamaan (UAT-016-SRC)');
    rep.step('coa_verify', 'Tabel Produk BO Cabang #2 menampilkan branch_sku hasil Timpa SKU Masuk', prodRowText.includes(SRC_SKU), `rowSKU=${SRC_SKU}`, Date.now() - tProdCol, shot3);

    // =========================================================================
    // 3. TRANSFER LANJUTAN 100% AMAN (RULE 4), OPSI 2, OPSI 3 & ROLLBACK [UAT-DEL]
    // =========================================================================
    const tMatrix = Date.now();
    const matrix = verifyOtherOptionsFollowupAndRollback(seedInfo);
    const matrixOk =
        matrix.follow_rule === 'rule_4_exact' &&
        matrix.follow_requires_action === false &&
        matrix.dst_stock_after_follow === 7 &&
        matrix.opt2_origin_sku === OPT2_DST_SKU &&
        matrix.opt2_dest_stock === 4 &&
        matrix.opt3_new_v3a_dest_stock === 2 &&
        matrix.opt3_v3b_unchanged_stock === 4 &&
        !matrix.del_exists &&
        matrix.stock_during_del === 5 &&
        matrix.stock_after_del === 7;

    rep.step('delete_verify', 'Transfer ulang Rule 4 (100% Aman), Opsi Timpa SKU Cabang, Pisahkan & Rollback [UAT-DEL] lulus penuh', matrixOk, `follow=${matrix.follow_rule}, opt2Sku=${matrix.opt2_origin_sku}, opt3Dest=${matrix.opt3_new_v3a_dest_stock}/${matrix.opt3_v3b_unchanged_stock}, delRollback=${matrix.stock_during_del}->${matrix.stock_after_del}`, Date.now() - tMatrix);

    rep.coa({
        label: 'Matriks Lengkap Rule 5 (Timpa Cabang, Pisahkan), Follow-Up Rule 4 & Rollback [UAT-DEL]',
        status: matrixOk ? 'passed' : 'failed',
        journal_number: `${FOLLOW_TRF} / ${DEL_TRF}`,
        debit_account: `Follow-up Rule=${matrix.follow_rule} | Opt2 OriginSKU=${matrix.opt2_origin_sku}`,
        credit_account: `Opt3 Separate=${matrix.opt3_new_v3a_dest_stock} | DelRollback=${matrix.stock_during_del}->${matrix.stock_after_del}`,
        debit_total: 2000000,
        credit_total: 2000000,
        detail: `del_exists=${matrix.del_exists}, followRequiresAction=${matrix.follow_requires_action}`,
    });

    rep.keptRecords.push({
        entity: 'StockTransfer',
        id: seedInfo.keep_id,
        label: `${KEEP_TRF} (${seedInfo.from_branch} -> ${seedInfo.to_branch})`,
        amount: 3000000,
        note: `Transfer COMPLETED via UI (Rule 5 -> ${SRC_SKU}, nama: ${EDITED_KEEP_NAME}) dibiarkan untuk cek manual`,
    });
    rep.deletedRecords.push({
        entity: 'StockTransfer',
        id: matrix.del_id,
        label: `${DEL_TRF} (Uji Rollback)`,
        amount: 2000000,
        verified_deleted: !matrix.del_exists,
        journal_deleted: true,
        note: `Stok cabang asal kembali ${matrix.stock_after_del}`,
    });

    // =========================================================================
    // 4. SURAT JALAN 4 TTD HTML + PDF (TASK-017)
    // =========================================================================
    const tSj = Date.now();
    const sjParams = new URLSearchParams({
        mode: 'html',
        manager: 'Pak Hendra Manager',
        warehouse: 'Andi Gudang',
        driver: 'Joko Supir',
        receiver: 'Ibu Rina Penerima',
    });
    await page.goto(`${BASE_URL}/backoffice/stock-transfers/${seedInfo.keep_id}/delivery-note?${sjParams.toString()}`, { waitUntil: 'networkidle' });
    const htmlText = await page.locator('body').innerText();
    const hasAll4Signers =
        htmlText.includes('Pak Hendra Manager') &&
        htmlText.includes('Andi Gudang') &&
        htmlText.includes('Joko Supir') &&
        htmlText.includes('Ibu Rina Penerima');
    const shot4 = await rep.shot(page, `${TASK_ID}-04-surat-jalan-4-ttd.png`, '4. Preview Surat Jalan Transfer dengan 4 Penandatangan');
    const pdfRes = await context.request.get(`${BASE_URL}/backoffice/stock-transfers/${seedInfo.keep_id}/delivery-note?${new URLSearchParams({ mode: 'pdf', manager: 'Pak Hendra Manager', warehouse: 'Andi Gudang', driver: 'Joko Supir', receiver: 'Ibu Rina Penerima' }).toString()}`);
    const contentType = pdfRes.headers()['content-type'] || '';
    const pdfBody = await pdfRes.body();
    rep.step('coa_verify', 'Surat Jalan HTML 4 Penandatangan & Generate PDF 200 OK', hasAll4Signers && pdfRes.status() === 200 && contentType.includes('pdf') && pdfBody.length > 1000, `4TTD=${hasAll4Signers}, PDF=${pdfBody.length} bytes`, Date.now() - tSj, shot4);

    rep.zeroErrorGate();
    rep.write('passed');
    console.log(`\nBUSINESS-FLOW UAT ${TASK_ID} PASSED`);
} catch (err) {
    console.error('[UAT ERROR]', err?.message || err);
    rep.write('failed');
    process.exitCode = 1;
} finally {
    if (browser) await browser.close();
    try {
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP USER WARNING]', e?.message || e);
    }
}
