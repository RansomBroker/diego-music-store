<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\OperationalType\CreateOperationalType;
use App\Actions\OperationalType\DeleteOperationalType;
use App\Actions\PosOtp\GeneratePosActionOtp;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\UpdatePOSSale;
use App\Helpers\AccountHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\ReportHelper;
use App\Livewire\PosOperationalTypes;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\OperationalType;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosOperationalTypesAndCoaMappingTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected User $cashierNoManage;
    protected ProductVariant $variantA;
    protected ProductVariant $variantB;
    protected CashSession $sessionA;
    protected CashSession $sessionB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        PermissionHelper::ensureAllPermissionsExist();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $cashierRole = Role::firstOrCreate(['name' => 'kasir', 'guard_name' => 'web']);
        $cashierRole->syncPermissions([
            Permission::findByName('fo.access', 'web'),
            Permission::findByName('fo.pos.view', 'web'),
            Permission::findByName('fo.pos.checkout', 'web'),
            Permission::findByName('fo.reports.operational', 'web'),
        ]);

        $this->branchA = Branch::create(['name' => 'Cabang A', 'address' => 'Jl. A', 'phone' => '08111', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang B', 'address' => 'Jl. B', 'phone' => '08222', 'is_active' => true]);

        $this->owner = User::factory()->create(['name' => 'Owner', 'is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->cashierNoManage = User::factory()->create(['name' => 'Kasir Biasa', 'is_active' => true]);
        $this->cashierNoManage->assignRole($cashierRole);
        $this->cashierNoManage->branches()->attach($this->branchA->id);

        $product = Product::create(['name' => 'Gitar Akustik Test', 'type' => 'physical', 'category' => 'Gitar', 'is_active' => true]);
        $this->variantA = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Natural',
            'sku' => 'GTR-A-01',
            'price' => 500000,
            'cost_price' => 300000,
            'is_active' => true,
        ]);
        $this->variantB = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Sunburst',
            'sku' => 'GTR-B-01',
            'price' => 600000,
            'cost_price' => 400000,
            'is_active' => true,
        ]);

        foreach ([$this->branchA, $this->branchB] as $branch) {
            foreach ([$this->variantA, $this->variantB] as $v) {
                ProductBranchStock::create(['product_variant_id' => $v->id, 'branch_id' => $branch->id, 'stock' => 20, 'hpp' => $v->cost_price]);
                ProductBranchPrice::create(['product_variant_id' => $v->id, 'branch_id' => $branch->id, 'price' => $v->price, 'cost_price' => $v->cost_price, 'hpp' => $v->cost_price]);
            }
            Account::firstOrCreate(
                ['branch_id' => $branch->id, 'code' => '111401001'],
                ['name' => 'PERSEDIAAN BARANG DAGANG', 'classification' => 'asset', 'normal_balance' => 'debit', 'is_header' => false, 'is_active' => true]
            );
            Account::firstOrCreate(
                ['branch_id' => $branch->id, 'code' => '611901001'],
                ['name' => 'BEBAN OPERASIONAL STOK', 'classification' => 'expense', 'normal_balance' => 'debit', 'is_header' => false, 'is_active' => true]
            );
        }

        $this->sessionA = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->owner->id,
            'opened_at' => now(),
            'opening_cash' => 1000000,
            'status' => 'open',
        ]);
        $this->sessionB = CashSession::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'opened_at' => now(),
            'opening_cash' => 1000000,
            'status' => 'open',
        ]);
    }

    public function test_auto_create_coa_and_split_journal_with_branch_isolation(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        // 1. Create custom operational type with auto-created COA in Branch A
        $endorse = app(CreateOperationalType::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Endorsement Artis',
            'new_account_name' => 'Beban Endorsement Artis',
        ]);

        $endorse->load('account');
        $this->assertSame('endorsement_artis', $endorse->code);
        $this->assertNotNull($endorse->account);
        $this->assertSame($this->branchA->id, $endorse->account->branch_id);
        $this->assertStringStartsWith('611901', $endorse->account->code);
        $this->assertSame('expense', strtolower($endorse->account->classification));
        $this->assertSame('debit', $endorse->account->normal_balance);
        $this->assertFalse($endorse->account->is_header);

        // Branch B must NOT see Branch A's custom operational type or COA
        $this->assertFalse(OperationalType::where('branch_id', $this->branchB->id)->where('code', 'endorsement_artis')->exists());
        $this->assertFalse(Account::where('branch_id', $this->branchB->id)->where('name', 'Beban Endorsement Artis')->exists());

        // 2. Create second operational type linked to an existing Expense COA in Branch A
        $promoAcc = Account::create([
            'branch_id' => $this->branchA->id,
            'code' => '611901050',
            'name' => 'Beban Sponsor Event',
            'classification' => 'expense',
            'normal_balance' => 'debit',
            'is_header' => false,
            'is_active' => true,
        ]);
        $sponsor = app(CreateOperationalType::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Sponsor Event',
            'account_id' => $promoAcc->id,
        ]);

        // 3. Checkout with 2 different operational types -> journal splits debit per COA
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'invoice_date' => now()->toDateString(),
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 500000, 'operational_type' => $endorse->code],
                ['variant_id' => $this->variantB->id, 'qty' => 1, 'price' => 600000, 'operational_type' => $sponsor->code],
            ],
        ]);

        $this->assertTrue($sale->is_operational_only);
        $this->assertStringStartsWith('OPR-', $sale->invoice_number);

        $journal = JournalEntry::where('reference_type', 'Sales')->where('reference_id', $sale->id)->firstOrFail();
        $invAccId = AccountHelper::resolveBranchInventoryAccountId($this->branchA->id);

        $this->assertTrue(JournalItem::where('journal_entry_id', $journal->id)->where('account_id', $endorse->account->id)->where('debit', 300000)->exists());
        $this->assertTrue(JournalItem::where('journal_entry_id', $journal->id)->where('account_id', $promoAcc->id)->where('debit', 400000)->exists());
        $this->assertTrue(JournalItem::where('journal_entry_id', $journal->id)->where('account_id', $invAccId)->where('credit', 700000)->exists());

        // Cannot delete operational type once used in a transaction
        $this->expectException(InvalidArgumentException::class);
        app(DeleteOperationalType::class)->execute($endorse);
    }

    public function test_missing_or_cross_branch_coa_throws_error_without_fallback(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        // Case 1: account_id is null
        $brokenType = OperationalType::create([
            'branch_id' => $this->branchA->id,
            'code' => 'tanpa_coa',
            'name' => 'Tanpa COA',
            'account_id' => null,
            'is_active' => true,
        ]);

        $threwNull = false;
        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'sales_rep_id' => $this->owner->id,
                'invoice_date' => now()->toDateString(),
                'items' => [
                    ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 500000, 'operational_type' => $brokenType->code],
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            $threwNull = true;
            $this->assertStringContainsString('belum memiliki akun COA', $e->getMessage());
        }
        $this->assertTrue($threwNull, 'CreatePOSSale must throw InvalidArgumentException when COA is missing.');
        $this->assertSame(0, Sale::count());

        // Case 2: account_id points to another branch's account (must also fail in UpdatePOSSale)
        $branchBAccount = Account::where('branch_id', $this->branchB->id)->where('code', '611901001')->firstOrFail();
        $brokenType->update(['account_id' => $branchBAccount->id]);

        $validSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Tunai',
            'paid_amount' => 500000,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 500000],
            ],
        ]);

        $threwCrossBranch = false;
        try {
            app(UpdatePOSSale::class)->execute($validSale, [
                'invoice_date' => now()->toDateString(),
                'items' => [
                    ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 500000, 'operational_type' => $brokenType->code],
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            $threwCrossBranch = true;
            $this->assertStringContainsString('belum memiliki akun COA', $e->getMessage());
        }
        $this->assertTrue($threwCrossBranch, 'UpdatePOSSale must throw InvalidArgumentException for cross-branch COA.');
    }

    public function test_create_branch_clones_operational_types_with_isolated_coa(): void
    {
        $this->actingAs($this->owner);
        OperationalType::ensureDefaultsForBranch($this->branchA->id);

        $custom = app(CreateOperationalType::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Giveaway Konten',
            'new_account_name' => 'Beban Giveaway Konten',
        ]);

        $newBranch = CreateBranch::execute([
            'name' => 'Cabang C Baru',
            'address' => 'Jl. C',
            'phone' => '08333',
            'is_active' => true,
        ]);

        $cloned = OperationalType::query()
            ->with('account')
            ->where('branch_id', $newBranch->id)
            ->where('code', $custom->code)
            ->first();

        $this->assertNotNull($cloned);
        $this->assertSame('Giveaway Konten', $cloned->name);
        $this->assertNotNull($cloned->account);
        $this->assertSame($newBranch->id, $cloned->account->branch_id);
        $this->assertNotSame($custom->account_id, $cloned->account_id);
    }

    public function test_livewire_page_permissions_crud_and_dynamic_report_kpis(): void
    {
        // Cashier without fo.operational_types.view gets 403
        $this->actingAs($this->cashierNoManage);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);
        $this->get(route('pos.operational-types'))->assertForbidden();

        // Owner accesses page & creates new type with auto-created COA
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $this->get(route('pos.operational-types'))
            ->assertOk()
            ->assertSee('Jenis Operasional');

        Livewire::test(PosOperationalTypes::class)
            ->call('openCreate')
            ->set('name', 'Display Toko')
            ->set('coaSearch', 'Beban Display Toko')
            ->call('selectNewAccountName')
            ->call('save')
            ->assertHasNoErrors();

        $created = OperationalType::query()
            ->with('account')
            ->where('branch_id', $this->branchA->id)
            ->where('code', 'display_toko')
            ->firstOrFail();

        $this->assertSame('Beban Display Toko', $created->account?->name);

        // Dynamic report KPI includes the newly created operational type
        $report = ReportHelper::getOperationalReport([
            'branchId' => $this->branchA->id,
            'dateFrom' => now()->toDateString(),
            'dateTo' => now()->toDateString(),
        ]);
        $this->assertArrayHasKey('display_toko', $report['by_type']);
        $this->assertSame('Display Toko', $report['by_type']['display_toko']['label']);

        $this->get(route('pos.reports.operational'))
            ->assertOk()
            ->assertSee('Display Toko');
    }

    public function test_document_title_defaults_custom_setting_and_branch_cloning(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        OperationalType::ensureDefaultsForBranch($this->branchA->id);

        $opInternal = OperationalType::where('branch_id', $this->branchA->id)->where('code', 'operasional_toko')->firstOrFail();
        $opCsr = OperationalType::where('branch_id', $this->branchA->id)->where('code', 'csr')->firstOrFail();
        $this->assertSame('Bukti Pemakaian Barang Internal', $opInternal->document_title);
        $this->assertSame('Berita Acara Serah Terima (BAST)', $opCsr->document_title);

        $csrSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'invoice_date' => now()->toDateString(),
            'operational_purpose' => 'Event Komunitas',
            'operational_recipient' => 'Komunitas Gitar',
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 500000, 'operational_type' => 'csr'],
            ],
        ]);

        $this->get(route('pos.receipt.operational', $csrSale))
            ->assertOk()
            ->assertSee('BERITA ACARA SERAH TERIMA (BAST)')
            ->assertSee('Event Komunitas')
            ->assertSee('Komunitas Gitar');

        $this->get(route('pos.receipt.operational.pdf', $csrSale))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Custom operational type with custom document title
        $custom = app(CreateOperationalType::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Demo Studio',
            'document_title' => 'Surat Jalan Demo Studio',
            'new_account_name' => 'Beban Demo Studio',
        ]);
        $customSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'invoice_date' => now()->toDateString(),
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 500000, 'operational_type' => $custom->code],
            ],
        ]);
        $this->get(route('pos.receipt.operational', $customSale))
            ->assertOk()
            ->assertSee('SURAT JALAN DEMO STUDIO');

        // Cloned branch preserves document_title
        $newBranch = CreateBranch::execute([
            'name' => 'Cabang D Judul',
            'address' => 'Jl. D',
            'phone' => '08444',
            'is_active' => true,
        ]);
        $clonedCustom = OperationalType::where('branch_id', $newBranch->id)->where('code', $custom->code)->firstOrFail();
        $this->assertSame('Surat Jalan Demo Studio', $clonedCustom->document_title);
    }
}
