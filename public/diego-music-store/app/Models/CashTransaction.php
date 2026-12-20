<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_no',
        'branch_id',
        'cash_session_id',
        'type',
        'transaction_date',
        'source_account_id',
        'destination_account_id',
        'amount',
        'notes',
        'status',
        'journal_entry_id',
        'created_by',
        'posted_at',
        'posted_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'posted_at' => 'datetime',
        'amount' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'source_account_id');
    }

    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'destination_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * Scope to transactions belonging exclusively to Front Office petty-cash cashier sessions,
     * excluding Backoffice entries (cash_session_id IS NULL) and Bank accounts (1112% / 1-11%).
     */
    public function scopeFrontOfficePettyCash(Builder $query): Builder
    {
        $isBankAccount = static function (Builder $accountQuery): void {
            $accountQuery->where(function (Builder $q): void {
                $q->where('code', 'like', '1112%')
                    ->orWhere('code', 'like', '1-11%')
                    ->orWhereRaw("LOWER(COALESCE(account_subtype, '')) = ?", ['bank']);
            });
        };

        $inTypes = ['in', 'inflow', 'cash_in'];

        return $query
            ->whereNotNull('cash_session_id')
            ->where(function (Builder $q) use ($inTypes, $isBankAccount): void {
                $q->where(function (Builder $inQ) use ($inTypes, $isBankAccount): void {
                    $inQ->whereIn('type', $inTypes)
                        ->whereDoesntHave('destinationAccount', $isBankAccount);
                })->orWhere(function (Builder $outQ) use ($inTypes, $isBankAccount): void {
                    $outQ->where(function (Builder $typeQ) use ($inTypes): void {
                        $typeQ->whereNotIn('type', $inTypes)->orWhereNull('type');
                    })->whereDoesntHave('sourceAccount', $isBankAccount);
                });
            });
    }

    public static function generateTransactionNo(?int $branchId = null): string
    {
        if ($branchId === null && auth()->check()) {
            try {
                $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $branchId = null;
            }
        }

        $date = now()->format('Ymd');
        $branchTag = Sale::resolveBranchInvoiceTag($branchId);
        $prefix = $branchTag !== '' ? 'CSH-' . $branchTag . '-' . $date . '-' : 'CSH-' . $date . '-';

        $lastTx = static::where('transaction_no', 'like', $prefix . '%')
            ->orderBy('transaction_no', 'desc')
            ->first();

        if ($lastTx) {
            $lastNum = intval(substr($lastTx->transaction_no, strlen($prefix)));
            $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }
}
