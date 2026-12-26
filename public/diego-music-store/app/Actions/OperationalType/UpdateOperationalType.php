<?php

namespace App\Actions\OperationalType;

use App\Models\OperationalType;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateOperationalType
{
    public function __construct(
        protected ResolveOrCreateOperationalExpenseAccount $resolveAccount
    ) {}

    public function execute(OperationalType $operationalType, array $data): OperationalType
    {
        $branchId = (int) $operationalType->branch_id;
        $name = trim((string) ($data['name'] ?? $operationalType->name));
        if ($name === '') {
            throw new InvalidArgumentException('Nama jenis operasional wajib diisi.');
        }

        $duplicateName = OperationalType::query()
            ->where('branch_id', $branchId)
            ->where('id', '!=', $operationalType->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();
        if ($duplicateName) {
            throw new InvalidArgumentException("Jenis operasional '{$name}' sudah ada di cabang ini.");
        }

        return DB::transaction(function () use ($operationalType, $branchId, $name, $data): OperationalType {
            $account = $this->resolveAccount->execute(
                branchId: $branchId,
                accountId: ! empty($data['account_id']) ? (int) $data['account_id'] : null,
                newAccountName: $data['new_account_name'] ?? null,
            );

            $operationalType->update([
                'name' => $name,
                'document_title' => filled($data['document_title'] ?? null)
                    ? trim((string) $data['document_title'])
                    : ($operationalType->document_title ?: OperationalType::DEFAULT_DOCUMENT_TITLE),
                'account_id' => $account->id,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $operationalType->is_active,
            ]);

            return $operationalType->fresh(['account']);
        });
    }
}

