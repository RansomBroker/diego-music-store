<?php

namespace Tests\Feature;

use App\Actions\Accounting\GenerateBalanceSheetReport;
use App\Actions\Branch\CreateBranch;
use App\Actions\Branch\EnsureBranchCoaAccounts;
use App\Actions\Branch\ProvisionBranchCoaAccounts;
use App\Helpers\AccountHelper;
use App\Helpers\BranchHelper;
use App\Helpers\FinancialReportHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiBranchCoaProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_branch_automatically_provisions_all_97_coa_accounts_with_hierarchy(): void
    {
        $branch = CreateBranch::execute([
            'name'       => 'Cabang Pontianak Kota',
            'store_name' => 'Diego Musik Pontianak',
            'city'       => 'Pontianak',
        ]);

        $this->assertDatabaseHas('branches', [
            'id'   => $branch->id,
            'name' => 'Cabang Pontianak Kota',
        ]);

        // Branch must have 97 detail accounts from CSV + 1 generated inventory account (98 details)
        // plus 2 inter-branch headers (112400000 & 211800000) -> 146 total when only 1 branch exists
        $detailCount = Account::where('branch_id', $branch->id)->where('is_header', false)->count();
        $this->assertEquals(98, $detailCount);
        $totalCount = Account::where('branch_id', $branch->id)->count();
        $this->assertEquals(146, $totalCount);

        $hutangKonsinyasi = Account::where('branch_id', $branch->id)->where('code', '211101002')->first();
        $this->assertNotNull($hutangKonsinyasi);
        $this->assertSame('HUTANG KONSINYASI', $hutangKonsinyasi->name);
        $this->assertSame('211100000', Account::find($hutangKonsinyasi->parent_id)?->code);

        $inventoryAdj = Account::where('branch_id', $branch->id)->where('code', '631101003')->first();
        $this->assertNotNull($inventoryAdj);
        $this->assertSame('SELISIH PENYESUAIAN STOK', $inventoryAdj->name);
        $this->assertSame('631100000', Account::find($inventoryAdj->parent_id)?->code);

        foreach (['111201006', '111202005', '111202008', '111300000', '111400000', '122101001', '122200000', '311200000', '311300000', '311400000', '631200000'] as $removedCode) {
            $this->assertNull(Account::where('branch_id', $branch->id)->where('code', $removedCode)->first());
        }

        // Verify all equity detail accounts (Modal, Prive, Laba Ditahan, Laba Tahun Berjalan) sit under 311100000 (MODAL)
        $modalHeader = Account::where('branch_id', $branch->id)->where('code', '311100000')->first();
        $this->assertNotNull($modalHeader);
        $this->assertTrue($modalHeader->is_header);
        foreach (['311101001', '311101002', '311101003', '311201001', '311301001'] as $equityDetailCode) {
            $equityAcc = Account::where('branch_id', $branch->id)->where('code', $equityDetailCode)->first();
            $this->assertNotNull($equityAcc, "Equity account {$equityDetailCode} should exist");
            $this->assertSame($modalHeader->id, $equityAcc->parent_id, "Equity account {$equityDetailCode} should be parented under MODAL (311100000)");
        }

        $balanceSheet = (new GenerateBalanceSheetReport())->execute(now()->format('Y-m-d'), $branch->id);
        $equityByCode = collect($balanceSheet['equity']['items'])->keyBy('code');
        $this->assertSame(1, $equityByCode['300000000']['level']);
        $this->assertSame(2, $equityByCode['311100000']['level']);
        foreach (['311101001', '311101002', '311101003', '311201001', '311301001'] as $equityDetailCode) {
            $this->assertSame(3, $equityByCode[$equityDetailCode]['level']);
            $this->assertSame('311100000', $equityByCode[$equityDetailCode]['parent_code']);
        }

        // Verify root headers (Level 1) exist
        $rootHeaders = Account::where('branch_id', $branch->id)->whereNull('parent_id')->count();
        $this->assertEquals(6, $rootHeaders);

        // Verify sub-headers (Level 2) and detail accounts have correct parent_id
        $kasBesar = Account::where('branch_id', $branch->id)->where('code', '111101001')->first();
        $this->assertNotNull($kasBesar);
        $this->assertFalse($kasBesar->is_header);
        $this->assertNotNull($kasBesar->parent_id);

        $parent = Account::find($kasBesar->parent_id);
        $this->assertNotNull($parent);
        $this->assertEquals('111100000', $parent->code);
        $this->assertEquals($branch->id, $parent->branch_id);

        // Verify pointer columns on branch use dedicated generated accounts (not generic 111401001/111601001/211601001)
        $branch->refresh();
        $branch->load(['inventoryAccount', 'interbranchReceivableAccount', 'interbranchPayableAccount']);
        $this->assertNotNull($branch->inventoryAccount);
        $this->assertSame($branch->id, $branch->inventoryAccount->branch_id);
        $this->assertNotEquals('111401001', $branch->inventoryAccount->code);
        $this->assertStringStartsWith('11180', $branch->inventoryAccount->code);
        $this->assertSame('Persediaan Barang Dagang - Cabang Pontianak Kota', $branch->inventoryAccount->name);

        $this->assertNotNull($branch->interbranchReceivableAccount);
        $this->assertSame($branch->id, $branch->interbranchReceivableAccount->branch_id);
        $this->assertTrue($branch->interbranchReceivableAccount->is_header);
        $this->assertSame(EnsureBranchCoaAccounts::INTERBRANCH_RECEIVABLE_HEADER_CODE, $branch->interbranchReceivableAccount->code);
        $this->assertSame('PIUTANG MUTASI ANTAR CABANG', $branch->interbranchReceivableAccount->name);

        $this->assertNotNull($branch->interbranchPayableAccount);
        $this->assertSame($branch->id, $branch->interbranchPayableAccount->branch_id);
        $this->assertTrue($branch->interbranchPayableAccount->is_header);
        $this->assertSame(EnsureBranchCoaAccounts::INTERBRANCH_PAYABLE_HEADER_CODE, $branch->interbranchPayableAccount->code);
        $this->assertSame('HUTANG MUTASI ANTAR CABANG', $branch->interbranchPayableAccount->name);
    }

    public function test_multiple_branches_can_have_identical_account_codes_without_collision(): void
    {
        $branchA = CreateBranch::execute([
            'name'       => 'Cabang A',
            'store_name' => 'Store A',
        ]);

        $branchB = CreateBranch::execute([
            'name'       => 'Cabang B',
            'store_name' => 'Store B',
        ]);

        $accountA = Account::where('branch_id', $branchA->id)->where('code', '111101001')->first();
        $accountB = Account::where('branch_id', $branchB->id)->where('code', '111101001')->first();

        $this->assertNotNull($accountA);
        $this->assertNotNull($accountB);
        $this->assertNotEquals($accountA->id, $accountB->id);
        $this->assertEquals('111101001', $accountA->code);
        $this->assertEquals('111101001', $accountB->code);
    }

    public function test_account_helper_resolves_account_belonging_to_active_branch(): void
    {
        $branchA = CreateBranch::execute(['name' => 'Cabang Alpha', 'store_name' => 'Alpha']);
        $branchB = CreateBranch::execute(['name' => 'Cabang Beta', 'store_name' => 'Beta']);

        $owner = User::create([
            'name'     => 'Owner Test',
            'username' => 'ownertest',
            'email'    => 'owner@test.com',
            'password' => bcrypt('password'),
        ]);

        // Acting as user with branch A active
        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id]);

        $resolvedA = AccountHelper::findByCode('111101001');
        $this->assertNotNull($resolvedA);
        $this->assertEquals($branchA->id, $resolvedA->branch_id);

        // Switch active session to branch B
        session(['pos_active_branch_id' => $branchB->id]);

        $resolvedB = AccountHelper::findByCode('111101001');
        $this->assertNotNull($resolvedB);
        $this->assertEquals($branchB->id, $resolvedB->branch_id);
    }

    public function test_provision_all_populates_missing_accounts_for_all_branches(): void
    {
        $branch1 = Branch::create(['name' => 'Cabang Tanpa Akun 1', 'is_active' => true]);
        $branch2 = Branch::create(['name' => 'Cabang Tanpa Akun 2', 'is_active' => true]);

        $this->assertEquals(0, Account::where('branch_id', $branch1->id)->count());
        $this->assertEquals(0, Account::where('branch_id', $branch2->id)->count());

        app(ProvisionBranchCoaAccounts::class)->executeAll();

        $this->assertEquals(100, Account::where('branch_id', $branch1->id)->where('is_header', false)->count());
        $this->assertEquals(100, Account::where('branch_id', $branch2->id)->where('is_header', false)->count());
        $this->assertEquals(148, Account::where('branch_id', $branch1->id)->count());
        $this->assertEquals(148, Account::where('branch_id', $branch2->id)->count());

        // Branch-scoped report account resolution must NOT leak branch2's generated accounts into branch1
        $branch1->refresh()->load('inventoryAccount');
        $branch2->refresh()->load('inventoryAccount');
        $branch1ReportCodes = FinancialReportHelper::resolveConsolidatedAccounts($branch1->id)['accounts']->pluck('code')->all();
        $this->assertContains($branch1->inventoryAccount->code, $branch1ReportCodes);
        $this->assertNotContains($branch2->inventoryAccount->code, $branch1ReportCodes);
    }

    public function test_repairs_generic_inventory_link_and_relinks_initial_stock_while_preserving_legacy_codes(): void
    {
        $branch = Branch::create(['name' => 'Cabang Pusat (Back Office)', 'is_active' => true]);
        app(ProvisionBranchCoaAccounts::class)->execute($branch);

        // Simulate prior polluted state: generic 111401001 hijacked and linked as branch inventory
        $genericInv = Account::where('branch_id', $branch->id)->where('code', '111401001')->firstOrFail();
        $genericInv->update(['name' => 'Persediaan Barang Dagang - Cabang Pusat (Back Office)']);
        $branch->update(['inventory_account_id' => $genericInv->id]);

        $equity = Account::where('branch_id', $branch->id)->where('code', '311101003')->firstOrFail();
        $stockEntry = JournalEntry::create([
            'branch_id' => $branch->id,
            'entry_no' => 'JV-STK-MIG-01',
            'date' => now()->toDateString(),
            'description' => 'Saldo Awal Persediaan',
            'reference_type' => 'InitialStock',
            'status' => 'posted',
            'posted_at' => now(),
        ]);
        JournalItem::create(['journal_entry_id' => $stockEntry->id, 'account_id' => $genericInv->id, 'debit' => 1952360700, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $stockEntry->id, 'account_id' => $equity->id, 'debit' => 0, 'credit' => 1952360700]);

        EnsureBranchCoaAccounts::execute($branch);
        $moved = EnsureBranchCoaAccounts::relinkInitialStockToGeneratedInventory($branch);

        $branch->refresh()->load('inventoryAccount');
        $genericInv->refresh();

        $this->assertSame(1, $moved);
        $this->assertSame('PERSEDIAAN BARANG DAGANG', $genericInv->name);
        $this->assertNotSame($genericInv->id, $branch->inventory_account_id);
        $this->assertStringStartsWith('11180', $branch->inventoryAccount->code);
        $this->assertSame(
            1,
            JournalItem::where('journal_entry_id', $stockEntry->id)->where('account_id', $branch->inventory_account_id)->count()
        );

        // Production legacy 11410001 with parent_id = null must be preserved and parented under 111800000
        $prodBranch = Branch::create(['name' => 'Cabang Prod Legacy', 'is_active' => true]);
        $legacyInv = Account::create([
            'code' => '11410001',
            'name' => 'Persediaan Barang Dagang - Cabang Prod Legacy',
            'classification' => 'asset',
            'account_subtype' => 'inventory',
            'normal_balance' => 'debit',
            'is_active' => true,
            'is_header' => false,
            'parent_id' => null,
        ]);
        $prodBranch->update(['inventory_account_id' => $legacyInv->id]);

        EnsureBranchCoaAccounts::execute($prodBranch);
        $prodBranch->refresh();
        $legacyInv->refresh();

        $this->assertSame($legacyInv->id, $prodBranch->inventory_account_id);
        $this->assertSame('11410001', $legacyInv->code);
        $this->assertNotNull($legacyInv->parent_id);
        $this->assertSame('111800000', Account::find($legacyInv->parent_id)?->code);
    }

    public function test_creating_multiple_branches_auto_generates_counterparty_interbranch_coa_and_rolls_up_header_balance(): void
    {
        $pusat = CreateBranch::execute(['name' => 'Cabang Pusat', 'store_name' => 'Diego Pusat']);
        $softGuitar = CreateBranch::execute(['name' => 'Soft Guitar Store', 'store_name' => 'Soft Guitar']);
        $singkawang = CreateBranch::execute(['name' => 'Diego Music Singkawang', 'store_name' => 'Diego Singkawang']);

        // Every branch must have PIUTANG MUTASI ANTAR CABANG (112400000) & HUTANG MUTASI ANTAR CABANG (211800000)
        // with counterparty children for the other 2 branches (not itself).
        foreach ([$pusat, $softGuitar, $singkawang] as $owner) {
            $recHeader = Account::where('branch_id', $owner->id)
                ->where('code', EnsureBranchCoaAccounts::INTERBRANCH_RECEIVABLE_HEADER_CODE)
                ->first();
            $payHeader = Account::where('branch_id', $owner->id)
                ->where('code', EnsureBranchCoaAccounts::INTERBRANCH_PAYABLE_HEADER_CODE)
                ->first();

            $this->assertNotNull($recHeader);
            $this->assertTrue($recHeader->is_header);
            $this->assertNotNull($payHeader);
            $this->assertTrue($payHeader->is_header);

            $recChildren = Account::where('branch_id', $owner->id)->where('parent_id', $recHeader->id)->get();
            $payChildren = Account::where('branch_id', $owner->id)->where('parent_id', $payHeader->id)->get();

            $this->assertCount(2, $recChildren, "Branch {$owner->name} should have 2 counterparty receivable accounts");
            $this->assertCount(2, $payChildren, "Branch {$owner->name} should have 2 counterparty payable accounts");
        }

        // Post Rp 500.000 to Soft Guitar Store and Rp 700.000 to Diego Music Singkawang on Cabang Pusat
        $recSoft = EnsureBranchCoaAccounts::resolveInterbranchReceivableAccount($pusat, $softGuitar);
        $recSkw = EnsureBranchCoaAccounts::resolveInterbranchReceivableAccount($pusat, $singkawang);
        $invPusat = Account::findOrFail($pusat->inventory_account_id);

        $entry = JournalEntry::create([
            'branch_id' => $pusat->id,
            'entry_no' => 'JV-MUTASI-ROLLUP',
            'date' => now()->format('Y-m-d'),
            'description' => 'Mutasi ke Soft Guitar & Singkawang',
            'status' => 'posted',
            'posted_at' => now(),
        ]);
        JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $recSoft->id, 'debit' => 500000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $recSkw->id, 'debit' => 700000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $entry->id, 'account_id' => $invPusat->id, 'debit' => 0, 'credit' => 1200000]);

        $report = (new GenerateBalanceSheetReport())->execute(now()->format('Y-m-d'), $pusat->id);
        $assetsByCode = collect($report['assets']['items'])->keyBy('code');

        $this->assertEquals(1200000.0, $assetsByCode[EnsureBranchCoaAccounts::INTERBRANCH_RECEIVABLE_HEADER_CODE]['balance']);
        $this->assertEquals(500000.0, $assetsByCode[$recSoft->code]['balance']);
        $this->assertEquals(700000.0, $assetsByCode[$recSkw->code]['balance']);

        // Renaming Soft Guitar Store must automatically update its counterparty COA name on Cabang Pusat & Singkawang
        \App\Actions\Branch\UpdateBranch::execute($softGuitar, ['name' => 'Soft Guitar Pontianak']);
        $recSoft->refresh();
        $this->assertSame('Piutang Mutasi Antar Cabang - Soft Guitar Pontianak', $recSoft->name);
    }
}
