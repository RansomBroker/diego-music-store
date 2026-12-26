<?php

namespace App\Actions\OperationalType;

use App\Models\Account;
use App\Models\AccountClassification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ResolveOrCreateOperationalExpenseAccount
{
    public const CODE_PREFIX = '611901';

    public function execute(int $branchId, ?int $accountId = null, ?string $newAccountName = null): Account
    {
        if ($branchId <= 0) {
            throw new InvalidArgumentException('Cabang tidak valid untuk penentuan akun COA.');
        }

        if ($accountId !== null && $accountId > 0) {
            $account = Account::query()
                ->where('branch_id', $branchId)
                ->where('is_header', false)
                ->find($accountId);

            if (! $account) {
                throw new InvalidArgumentException('Akun COA yang dipilih tidak valid untuk cabang ini.');
            }

            return $account;
        }

        $cleanName = trim((string) $newAccountName);
        if ($cleanName === '') {
            throw new InvalidArgumentException('Akun COA Beban wajib dipilih atau ketik nama akun baru.');
        }

        return DB::transaction(function () use ($branchId, $cleanName): Account {
            $existing = Account::query()
                ->where('branch_id', $branchId)
                ->where('is_header', false)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
                ->first();

            if ($existing) {
                return $existing;
            }

            $parent = Account::query()
                ->where('branch_id', $branchId)
                ->where('code', '611900000')
                ->first()
                ?? Account::query()
                    ->where('branch_id', $branchId)
                    ->where('code', '600000000')
                    ->first()
                ?? Account::query()
                    ->where('branch_id', $branchId)
                    ->where('is_header', true)
                    ->whereRaw('LOWER(classification) = ?', ['expense'])
                    ->orderBy('code')
                    ->first();

            $classificationId = AccountClassification::query()
                ->where(fn ($q) => $q->where('key', 'expense')->orWhere('key', 'Expense'))
                ->value('id');

            $existingCodes = Account::query()
                ->where('branch_id', $branchId)
                ->where('code', 'like', self::CODE_PREFIX . '%')
                ->pluck('code');

            $maxSeq = 0;
            foreach ($existingCodes as $code) {
                $suffix = substr((string) $code, strlen(self::CODE_PREFIX));
                if (ctype_digit($suffix)) {
                    $num = (int) $suffix;
                    if ($num > $maxSeq) {
                        $maxSeq = $num;
                    }
                }
            }

            $nextSeq = $maxSeq + 1;
            $candidate = self::CODE_PREFIX . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            while (Account::query()->where('branch_id', $branchId)->where('code', $candidate)->exists()) {
                $nextSeq++;
                $candidate = self::CODE_PREFIX . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            }

            return Account::create([
                'branch_id' => $branchId,
                'code' => $candidate,
                'name' => $cleanName,
                'classification' => 'expense',
                'account_classification_id' => $classificationId ? (int) $classificationId : null,
                'normal_balance' => 'debit',
                'is_header' => false,
                'is_active' => true,
                'parent_id' => $parent?->id,
            ]);
        });
    }
}

