<?php

namespace App\Models;

use App\Helpers\BranchHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalType extends Model
{
    use HasFactory;

    public const DEFAULT_TYPES = [
        'operasional_toko' => 'Operasional Toko',
        'complimentary' => 'Complimentary',
        'csr' => 'CSR',
    ];

    public const DEFAULT_DOCUMENT_TITLE = 'Berita Acara Serah Terima (BAST)';

    public const DEFAULT_DOCUMENT_TITLES = [
        'operasional_toko' => 'Bukti Pemakaian Barang Internal',
        'complimentary' => 'Berita Acara Serah Terima (BAST)',
        'csr' => 'Berita Acara Serah Terima (BAST)',
    ];

    protected $fillable = [
        'branch_id',
        'code',
        'name',
        'document_title',
        'account_id',
        'is_active',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'account_id' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (OperationalType $type): void {
            if (! empty($type->branch_id)) {
                return;
            }

            $branchId = null;
            if (auth()->check()) {
                try {
                    $branchId = BranchHelper::getActiveBranchId();
                } catch (\Throwable) {
                    $branchId = null;
                }
            }

            if (! $branchId) {
                $branchId = Branch::query()->where('is_active', true)->orderBy('id')->value('id')
                    ?? Branch::query()->orderBy('id')->value('id');
            }

            if ($branchId) {
                $type->branch_id = (int) $branchId;
            }
        });

        $clearCache = static function (OperationalType $type): void {
            static::forgetBranchCache($type->branch_id ? (int) $type->branch_id : null);
            $originalBranchId = $type->getOriginal('branch_id');
            if ($originalBranchId && (int) $originalBranchId !== (int) $type->branch_id) {
                static::forgetBranchCache((int) $originalBranchId);
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function scopeForBranch(Builder $query, ?int $branchId = null): Builder
    {
        $targetBranchId = $branchId ?: BranchHelper::getActiveBranchId();
        return $query->where('branch_id', $targetBranchId);
    }

    public static function branchCacheKey(?int $branchId): string
    {
        return $branchId ? "pos_operational_types_branch_{$branchId}" : 'pos_operational_types_branch_all';
    }

    public static function forgetBranchCache(?int $branchId = null): void
    {
        cache()->forget(static::branchCacheKey($branchId));
        cache()->forget('pos_operational_types_branch_all');
    }

    /**
     * Seed default operational types ONLY when a branch has zero rows in operational_types.
     * Never used as a silent fallback for misconfigured existing rows.
     */
    public static function ensureDefaultsForBranch(int $branchId): void
    {
        if (static::query()->where('branch_id', $branchId)->exists()) {
            return;
        }

        $defaultAccount = Account::query()
            ->where('branch_id', $branchId)
            ->where('code', '611901001')
            ->where('is_header', false)
            ->first()
            ?? Account::firstOrCreate(
                [
                    'branch_id' => $branchId,
                    'code' => '611901001',
                ],
                [
                    'name' => 'BEBAN OPERASIONAL STOK',
                    'classification' => 'expense',
                    'normal_balance' => 'debit',
                    'is_header' => false,
                    'is_active' => true,
                ]
            );
        $defaultAccountId = (int) $defaultAccount->id;

        foreach (self::DEFAULT_TYPES as $code => $name) {
            static::query()->firstOrCreate(
                [
                    'branch_id' => $branchId,
                    'code' => $code,
                ],
                [
                    'name' => $name,
                    'document_title' => self::DEFAULT_DOCUMENT_TITLES[$code] ?? self::DEFAULT_DOCUMENT_TITLE,
                    'account_id' => $defaultAccountId,
                    'is_active' => true,
                ]
            );
        }

        static::forgetBranchCache($branchId);
    }

    /**
     * Get cached operational types strictly scoped to a branch.
     *
     * @return Collection<int, OperationalType>
     */
    public static function getCachedForBranch(?int $branchId, bool $onlyActive = false): Collection
    {
        if ($branchId && static::query()->where('branch_id', $branchId)->doesntExist()) {
            static::ensureDefaultsForBranch($branchId);
        }

        $items = cache()->remember(static::branchCacheKey($branchId), 600, function () use ($branchId) {
            return static::query()
                ->with('account:id,branch_id,code,name,classification,is_header,is_active')
                ->when($branchId, fn (Builder $q) => $q->where('branch_id', $branchId))
                ->orderBy('id')
                ->get();
        });

        if ($onlyActive) {
            return $items->where('is_active', true)->values();
        }

        return $items;
    }

    /**
     * @return array<string, string> [code => name]
     */
    public static function optionsForBranch(?int $branchId, bool $onlyActive = true): array
    {
        return static::getCachedForBranch($branchId, $onlyActive)
            ->mapWithKeys(fn (OperationalType $type) => [(string) $type->code => (string) $type->name])
            ->all();
    }

    public static function resolveByCodeForBranch(string $code, ?int $branchId): ?self
    {
        $normalized = trim($code);
        if ($normalized === '') {
            return null;
        }

        return static::getCachedForBranch($branchId, false)
            ->firstWhere('code', $normalized);
    }

    public static function resolveDocumentTitleForSale(Sale $sale): string
    {
        $items = $sale->relationLoaded('items')
            ? $sale->items
            : $sale->items()->whereNotNull('operational_type')->get();

        $code = (string) ($items->first(fn ($it) => filled($it->operational_type))?->operational_type ?? '');
        if ($code === '') {
            return self::DEFAULT_DOCUMENT_TITLE;
        }

        $opType = static::resolveByCodeForBranch($code, $sale->branch_id ? (int) $sale->branch_id : null);
        if ($opType && filled($opType->document_title)) {
            return trim((string) $opType->document_title);
        }

        return self::DEFAULT_DOCUMENT_TITLES[$code] ?? self::DEFAULT_DOCUMENT_TITLE;
    }
}

