<?php

namespace App\Actions\OperationalType;

use App\Models\OperationalType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateOperationalType
{
    public function __construct(
        protected ResolveOrCreateOperationalExpenseAccount $resolveAccount
    ) {}

    public function execute(array $data): OperationalType
    {
        $branchId = (int) ($data['branch_id'] ?? 0);
        if ($branchId <= 0) {
            throw new InvalidArgumentException('Cabang tidak valid.');
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Nama jenis operasional wajib diisi.');
        }

        $duplicateName = OperationalType::query()
            ->where('branch_id', $branchId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();
        if ($duplicateName) {
            throw new InvalidArgumentException("Jenis operasional '{$name}' sudah ada di cabang ini.");
        }

        return DB::transaction(function () use ($data, $branchId, $name): OperationalType {
            $account = $this->resolveAccount->execute(
                branchId: $branchId,
                accountId: ! empty($data['account_id']) ? (int) $data['account_id'] : null,
                newAccountName: $data['new_account_name'] ?? null,
            );

            $baseCode = Str::slug($name, '_');
            if ($baseCode === '') {
                $baseCode = 'operasional';
            }
            $baseCode = Str::limit($baseCode, 90, '');

            $code = $baseCode;
            $suffix = 2;
            while (OperationalType::query()->where('branch_id', $branchId)->where('code', $code)->exists()) {
                $code = "{$baseCode}_{$suffix}";
                $suffix++;
            }

            return OperationalType::create([
                'branch_id' => $branchId,
                'code' => $code,
                'name' => $name,
                'document_title' => filled($data['document_title'] ?? null)
                    ? trim((string) $data['document_title'])
                    : OperationalType::DEFAULT_DOCUMENT_TITLE,
                'account_id' => $account->id,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ]);
        });
    }
}

