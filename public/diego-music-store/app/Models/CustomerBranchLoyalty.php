<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerBranchLoyalty extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'customer_id',
        'is_active',
        'points_balance',
        'joined_at',
        'expires_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'customer_id' => 'integer',
        'is_active' => 'boolean',
        'points_balance' => 'integer',
        'joined_at' => 'date',
        'expires_at' => 'date',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyPointTransaction::class, 'customer_branch_loyalty_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->where('branch_id', $branchId);
    }

    public function isExpired(?CarbonInterface $asOf = null): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return $this->expires_at->copy()->endOfDay()->lt($asOf ?? now());
    }

    public function isCurrentlyActive(?CarbonInterface $asOf = null): bool
    {
        return $this->is_active && ! $this->isExpired($asOf);
    }

    public function statusLabel(?CarbonInterface $asOf = null): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }

        if ($this->isExpired($asOf)) {
            return 'Kadaluarsa';
        }

        return 'Aktif';
    }
}

