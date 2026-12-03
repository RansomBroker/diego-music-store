<?php

namespace App\Actions\Branch;

use App\Models\Account;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;

class EnsureBranchCoaAccounts
{
    public const INTERBRANCH_RECEIVABLE_HEADER_CODE = '112400000';
    public const INTERBRANCH_PAYABLE_HEADER_CODE = '211800000';
    public const INTERBRANCH_RECEIVABLE_PREFIX = '11240';
    public const INTERBRANCH_PAYABLE_PREFIX = '21180';

    /**
     * Generic CSV COA codes that must never be renamed or hijacked as branch-specific generated accounts.
     *
     * @var array<int, string>
     */
    private const GENERIC_SYSTEM_CODES = [
        '111401001',
        '111601001',
        '211601001',
        '111301001',
        '211101001',
        '111800000',
        '111600000',
        '211300000',
        self::INTERBRANCH_RECEIVABLE_HEADER_CODE,
        self::INTERBRANCH_PAYABLE_HEADER_CODE,
    ];

    public static function counterpartyReceivableCode(int $counterpartyBranchId): string
    {
        return self::INTERBRANCH_RECEIVABLE_PREFIX . str_pad((string) max(1, $counterpartyBranchId), 4, '0', STR_PAD_LEFT);
    }

    public static function counterpartyPayableCode(int $counterpartyBranchId): string
    {
        return self::INTERBRANCH_PAYABLE_PREFIX . str_pad((string) max(1, $counterpartyBranchId), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ensure a branch has all 97 CSV COA accounts plus its generated branch-specific
     * inventory and inter-branch mutation header + counterparty accounts.
     */
    public static function execute(Branch $branch): Branch
    {
        // ProvisionBranchCoaAccounts finishes by calling ensureGeneratedAccounts($branch)
        app(ProvisionBranchCoaAccounts::class)->execute($branch);

        return $branch->fresh();
    }

    /**
     * Ensure dedicated generated branch accounts exist without overwriting existing CSV provisioning.
     */
    public static function ensureGeneratedAccounts(Branch $branch): Branch
    {
        return DB::transaction(function () use ($branch) {
            $branch->refresh();

            $inventoryParent = Account::where('branch_id', $branch->id)->where('code', '111800000')->first()
                ?? Account::where('code', '111800000')->first();

            $branch->inventory_account_id = static::ensureBranchAccount(
                branch: $branch,
                accountId: $branch->inventory_account_id,
                parent: $inventoryParent,
                existingName: 'Persediaan Barang Dagang - ' . $branch->name,
                codePrefix: '11180',
                classification: 'asset',
                subtype: 'inventory',
                normalBalance: 'debit',
            )->id;

            [$receivableHeader, $payableHeader] = static::ensureInterbranchHeaders($branch);

            // Preserve any explicitly assigned non-legacy/custom detail account, otherwise point to the branch's header
            $oldReceivableId = $branch->interbranch_receivable_account_id;
            $oldPayableId = $branch->interbranch_payable_account_id;

            $branch->interbranch_receivable_account_id = $receivableHeader->id;
            $branch->interbranch_payable_account_id = $payableHeader->id;
            $branch->save();

            // Clean up legacy self-named 11160xxxx / 21130xxxx accounts if unused by any journal items
            static::cleanupUnusedLegacyInterbranchAccount($oldReceivableId, $receivableHeader->id);
            static::cleanupUnusedLegacyInterbranchAccount($oldPayableId, $payableHeader->id);

            // Sync counterparty detail accounts bidirectionally across all branches
            static::syncInterbranchCounterpartyAccounts($branch);

            return $branch->fresh();
        });
    }

    /**
     * Ensure PIUTANG MUTASI ANTAR CABANG (112400000) and HUTANG MUTASI ANTAR CABANG (211800000)
     * Level-2 header accounts exist on the given branch.
     *
     * @return array{0: Account, 1: Account}
     */
    public static function ensureInterbranchHeaders(Branch $branch): array
    {
        $assetRoot = Account::where('branch_id', $branch->id)->where('code', '100000000')->first()
            ?? Account::whereNull('branch_id')->where('code', '100000000')->first();
        $liabilityRoot = Account::where('branch_id', $branch->id)->where('code', '200000000')->first()
            ?? Account::whereNull('branch_id')->where('code', '200000000')->first();

        $receivableHeader = Account::updateOrCreate(
            [
                'code' => self::INTERBRANCH_RECEIVABLE_HEADER_CODE,
                'branch_id' => $branch->id,
            ],
            [
                'name' => 'PIUTANG MUTASI ANTAR CABANG',
                'classification' => 'asset',
                'account_subtype' => 'interbranch_receivable',
                'normal_balance' => 'debit',
                'is_header' => true,
                'parent_id' => $assetRoot?->id,
                'is_active' => true,
            ]
        );

        $payableHeader = Account::updateOrCreate(
            [
                'code' => self::INTERBRANCH_PAYABLE_HEADER_CODE,
                'branch_id' => $branch->id,
            ],
            [
                'name' => 'HUTANG MUTASI ANTAR CABANG',
                'classification' => 'liability',
                'account_subtype' => 'interbranch_payable',
                'normal_balance' => 'credit',
                'is_header' => true,
                'parent_id' => $liabilityRoot?->id,
                'is_active' => true,
            ]
        );

        return [$receivableHeader, $payableHeader];
    }

    /**
     * Synchronize counterparty inter-branch receivable & payable detail accounts
     * bidirectionally between $branch and every other branch in the system.
     */
    public static function syncInterbranchCounterpartyAccounts(Branch $branch): void
    {
        [$branchReceivableHeader, $branchPayableHeader] = static::ensureInterbranchHeaders($branch);

        // Ensure pointer columns stay linked to headers when unset or pointing to legacy accounts
        if (! $branch->interbranch_receivable_account_id) {
            $branch->interbranch_receivable_account_id = $branchReceivableHeader->id;
        }
        if (! $branch->interbranch_payable_account_id) {
            $branch->interbranch_payable_account_id = $branchPayableHeader->id;
        }
        if ($branch->isDirty(['interbranch_receivable_account_id', 'interbranch_payable_account_id'])) {
            $branch->save();
        }

        $otherBranches = Branch::query()
            ->where('id', '!=', $branch->id)
            ->orderBy('id')
            ->get();

        foreach ($otherBranches as $otherBranch) {
            // 1. On $branch: create/update counterparty accounts pointing to $otherBranch
            static::upsertCounterpartyAccount(
                ownerBranch: $branch,
                counterpartyBranch: $otherBranch,
                header: $branchReceivableHeader,
                type: 'receivable',
            );
            static::upsertCounterpartyAccount(
                ownerBranch: $branch,
                counterpartyBranch: $otherBranch,
                header: $branchPayableHeader,
                type: 'payable',
            );

            // 2. On $otherBranch: create/update counterparty accounts pointing to $branch
            [$otherReceivableHeader, $otherPayableHeader] = static::ensureInterbranchHeaders($otherBranch);
            static::upsertCounterpartyAccount(
                ownerBranch: $otherBranch,
                counterpartyBranch: $branch,
                header: $otherReceivableHeader,
                type: 'receivable',
            );
            static::upsertCounterpartyAccount(
                ownerBranch: $otherBranch,
                counterpartyBranch: $branch,
                header: $otherPayableHeader,
                type: 'payable',
            );
        }
    }

    /**
     * Resolve (or auto-create) the counterparty Piutang Mutasi Antar Cabang detail account
     * on $fromBranch for transfers sent to $toBranch.
     */
    public static function resolveInterbranchReceivableAccount(Branch $fromBranch, Branch $toBranch): Account
    {
        [$receivableHeader] = static::ensureInterbranchHeaders($fromBranch);

        return static::upsertCounterpartyAccount(
            ownerBranch: $fromBranch,
            counterpartyBranch: $toBranch,
            header: $receivableHeader,
            type: 'receivable',
        );
    }

    /**
     * Resolve (or auto-create) the counterparty Hutang Mutasi Antar Cabang detail account
     * on $toBranch for transfers received from $fromBranch.
     */
    public static function resolveInterbranchPayableAccount(Branch $toBranch, Branch $fromBranch): Account
    {
        [, $payableHeader] = static::ensureInterbranchHeaders($toBranch);

        return static::upsertCounterpartyAccount(
            ownerBranch: $toBranch,
            counterpartyBranch: $fromBranch,
            header: $payableHeader,
            type: 'payable',
        );
    }

    /**
     * Sync inter-branch headers & counterparty accounts across every existing branch.
     */
    public static function syncAllInterbranchAccounts(): int
    {
        $branches = Branch::query()->orderBy('id')->get();
        $count = 0;

        foreach ($branches as $branch) {
            static::ensureGeneratedAccounts($branch);
            $count++;
        }

        return $count;
    }

    private static function upsertCounterpartyAccount(
        Branch $ownerBranch,
        Branch $counterpartyBranch,
        Account $header,
        string $type,
    ): Account {
        $isReceivable = $type === 'receivable';
        $code = $isReceivable
            ? static::counterpartyReceivableCode($counterpartyBranch->id)
            : static::counterpartyPayableCode($counterpartyBranch->id);
        $name = ($isReceivable ? 'Piutang Mutasi Antar Cabang - ' : 'Hutang Mutasi Antar Cabang - ') . $counterpartyBranch->name;

        return Account::updateOrCreate(
            [
                'code' => $code,
                'branch_id' => $ownerBranch->id,
            ],
            [
                'name' => $name,
                'classification' => $isReceivable ? 'asset' : 'liability',
                'account_subtype' => $isReceivable ? 'interbranch_receivable' : 'interbranch_payable',
                'normal_balance' => $isReceivable ? 'debit' : 'credit',
                'is_header' => false,
                'parent_id' => $header->id,
                'is_active' => true,
            ]
        );
    }

    private static function cleanupUnusedLegacyInterbranchAccount(?int $oldAccountId, int $newHeaderId): void
    {
        if (! $oldAccountId || $oldAccountId === $newHeaderId) {
            return;
        }

        $oldAccount = Account::find($oldAccountId);
        if (! $oldAccount || $oldAccount->is_header) {
            return;
        }

        $isLegacySelfNamed = str_starts_with(mb_strtolower($oldAccount->name), 'piutang antar cabang -')
            || str_starts_with(mb_strtolower($oldAccount->name), 'hutang antar cabang -');

        if (! $isLegacySelfNamed) {
            return;
        }

        $hasJournalItems = \App\Models\JournalItem::where('account_id', $oldAccount->id)->exists();
        if (! $hasJournalItems) {
            $oldAccount->delete();
        }
    }

    /**
     * Find and repair an existing branch-specific account, or create one.
     * Existing generated/legacy account IDs and codes (e.g. 11410001/14110001) are preserved.
     */
    private static function ensureBranchAccount(
        Branch $branch,
        ?int $accountId,
        ?Account $parent,
        string $existingName,
        string $codePrefix,
        string $classification,
        string $subtype,
        string $normalBalance,
    ): Account {
        $account = $accountId
            ? Account::find($accountId)
            : null;

        if ($account && in_array($account->code, self::GENERIC_SYSTEM_CODES, true)) {
            // Restore generic 111401001 name if a prior bug renamed it into a branch inventory name
            if ($account->code === '111401001' && str_starts_with(mb_strtolower($account->name), 'persediaan barang dagang -')) {
                $account->update(['name' => 'PERSEDIAAN BARANG DAGANG']);
            }
            $account = null;
        }

        // Preserve any non-generic account explicitly linked on the branch (e.g., 11410001, 14110001)
        if ($account) {
            $dirty = false;
            if ($account->branch_id === null) {
                $account->branch_id = $branch->id;
                $dirty = true;
            }
            if ($account->parent_id === null && $parent) {
                $account->parent_id = $parent->id;
                $dirty = true;
            }
            if ($dirty) {
                $account->save();
            }

            return $account;
        }

        $account = Account::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($existingName)])
            ->where(function ($q) use ($branch): void {
                $q->where('branch_id', $branch->id)->orWhereNull('branch_id');
            })
            ->whereNotIn('code', self::GENERIC_SYSTEM_CODES)
            ->first();

        $attributes = [
            'branch_id' => $branch->id,
            'name' => $existingName,
            'classification' => $classification,
            'account_subtype' => $subtype,
            'normal_balance' => $normalBalance,
            'is_active' => true,
            'is_header' => false,
        ];

        // Keep an existing parent when the canonical parent is not seeded yet.
        if ($parent) {
            $attributes['parent_id'] = $parent->id;
        }

        if ($account) {
            $account->fill($attributes);
            $account->save();

            return $account;
        }

        // COA codes use a consistent 9-digit format: 5-digit family + 4-digit branch suffix.
        $suffix = max(1, (int) $branch->id);
        do {
            $code = $codePrefix . str_pad((string) $suffix, 4, '0', STR_PAD_LEFT);
            $suffix++;
        } while (Account::where('code', $code)->exists());

        return Account::create($attributes + [
            'code' => $code,
            'parent_id' => $parent?->id,
        ]);
    }

    /**
     * Re-link InitialStock journal items on a branch from generic 111401001
     * to the branch's dedicated generated inventory account.
     */
    public static function relinkInitialStockToGeneratedInventory(Branch $branch): int
    {
        $branch->refresh();
        $generatedInventory = $branch->inventoryAccount;

        if (! $generatedInventory || in_array($generatedInventory->code, self::GENERIC_SYSTEM_CODES, true)) {
            return 0;
        }

        $genericIds = Account::query()
            ->where('code', '111401001')
            ->pluck('id');

        if ($genericIds->isEmpty()) {
            return 0;
        }

        $entryIds = \App\Models\JournalEntry::query()
            ->where('branch_id', $branch->id)
            ->where('reference_type', 'InitialStock')
            ->pluck('id');

        if ($entryIds->isEmpty()) {
            return 0;
        }

        return (int) \App\Models\JournalItem::query()
            ->whereIn('journal_entry_id', $entryIds)
            ->whereIn('account_id', $genericIds)
            ->update(['account_id' => $generatedInventory->id]);
    }

    /**
     * Provision accounts for every branch that is missing any COA link.
     */
    public static function executeAll(): int
    {
        $count = 0;

        foreach (Branch::query()->orderBy('id')->get() as $branch) {
            static::execute($branch);
            $count++;
        }

        return $count;
    }
}
