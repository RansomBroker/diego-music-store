<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'cash_session_id',
        'customer_id',
        'sales_rep_id',
        'invoice_number',
        'invoice_date',
        'subtotal',
        'discount_amount',
        'loyalty_points_earned',
        'loyalty_points_redeemed',
        'loyalty_discount_amount',
        'loyalty_points_balance_after',
        'tax_amount',
        'rounding_amount',
        'grand_total',
        'paid_amount',
        'change_amount',
        'payment_method',
        'status',
        'is_operational_only',
        'operational_purpose',
        'operational_recipient',
        'created_by',
        'sale_category',
        'sale_category_id',
        'pricing_tier_id',
        'sales_quotation_id',
        'notes',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'loyalty_points_earned' => 'integer',
        'loyalty_points_redeemed' => 'integer',
        'loyalty_discount_amount' => 'integer',
        'loyalty_points_balance_after' => 'integer',
        'tax_amount' => 'integer',
        'rounding_amount' => 'integer',
        'grand_total' => 'integer',
        'paid_amount' => 'integer',
        'change_amount' => 'integer',
        'is_operational_only' => 'boolean',
        'sale_category_id' => 'integer',
        'pricing_tier_id' => 'integer',
        'sales_quotation_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $sale): void {
            if (! \Illuminate\Support\Facades\Schema::hasColumn($sale->getTable(), 'sale_category_id')) {
                return;
            }
            if ($sale->sale_category_id && empty($sale->sale_category)) {
                $cat = SaleCategory::find($sale->sale_category_id);
                if ($cat) {
                    $sale->sale_category = $cat->name;
                }
            } elseif (! $sale->sale_category_id && ! empty($sale->sale_category)) {
                $cat = SaleCategory::query()
                    ->when($sale->branch_id, fn ($q) => $q->where('branch_id', $sale->branch_id))
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim((string) $sale->sale_category))])
                    ->first();
                if ($cat) {
                    $sale->sale_category_id = $cat->id;
                }
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesQuotation(): BelongsTo
    {
        return $this->belongsTo(SalesQuotation::class, 'sales_quotation_id');
    }

    public function salesRep(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_rep_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function saleCategory(): BelongsTo
    {
        return $this->belongsTo(SaleCategory::class, 'sale_category_id');
    }

    public function pricingTier(): BelongsTo
    {
        return $this->belongsTo(PricingTier::class, 'pricing_tier_id');
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyPointTransaction::class);
    }

    public function getSaleCategoryDisplayAttribute(): string
    {
        if ($this->relationLoaded('saleCategory') && $this->saleCategory) {
            return (string) $this->saleCategory->name;
        }

        if ($this->sale_category_id) {
            return (string) ($this->saleCategory?->name ?? $this->sale_category ?? '-');
        }

        return (string) ($this->sale_category ?: '-');
    }

    public function hasOperationalItems(): bool
    {
        if ($this->is_operational_only) {
            return true;
        }

        if ($this->relationLoaded('items')) {
            return $this->items->contains(fn (SaleItem $item) => $item->isOperational());
        }

        return $this->items()->whereNotNull('operational_type')->exists();
    }

    /**
     * Resolve dynamic payment method display label from related sale_payments -> payment_methods,
     * falling back to the stored payment_method string snapshot if no relational payments exist.
     */
    public function getPaymentMethodDisplayAttribute(): string
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->with('paymentMethod.parent')->get();

        $labels = $payments
            ->map(fn (SalePayment $payment) => $payment->paymentMethod?->formatCheckoutLabel())
            ->filter()
            ->unique()
            ->values();

        if ($labels->isEmpty()) {
            return (string) ($this->payment_method ?: 'Tunai');
        }

        $display = $labels->implode(' & ');

        // Preserve any receivable settlement suffix (e.g. "(Lunas via ...)" or "(Dicicil ...)")
        if (preg_match('/(\s*\((?:Lunas|Dicicil)[^)]*\).*)$/i', (string) $this->payment_method, $matches)) {
            $display .= $matches[1];
        }

        return $display;
    }

    public static function resolveBranchInvoiceTag(?int $branchId): string
    {
        if (!$branchId) {
            return '';
        }

        $mainBranchId = Branch::query()->orderBy('id')->value('id');
        if ($mainBranchId !== null && (int) $branchId === (int) $mainBranchId) {
            return '';
        }

        $branch = Branch::find($branchId);
        if (!$branch) {
            return '';
        }

        $raw = strtoupper(trim((string) ($branch->sku_prefix ?? '')));
        $clean = preg_replace('/[^A-Z0-9]+/', '', $raw) ?? '';

        return $clean !== '' ? $clean : ('B' . $branch->id);
    }

    public static function buildBranchDocumentPrefix(string $docCode, string $datePart, ?int $branchId = null): string
    {
        if ($branchId === null && auth()->check()) {
            try {
                $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $branchId = null;
            }
        }

        $branchTag = self::resolveBranchInvoiceTag($branchId);

        return $branchTag !== ''
            ? "{$docCode}-{$branchTag}-{$datePart}-"
            : "{$docCode}-{$datePart}-";
    }

    public static function generateInvoiceNumber(?string $categoryName = null, ?int $branchId = null): string
    {
        $branchTag = self::resolveBranchInvoiceTag($branchId);

        if ($categoryName) {
            $category = SaleCategory::resolveByNameForBranch($categoryName, $branchId);
            if ($category && !empty($category->prefix)) {
                $prefix = $category->prefix;
                $normalizedPrefix = rtrim(trim($prefix), '-');

                if ($branchTag !== '') {
                    if (preg_match('/^(INV)-(.+)$/i', $normalizedPrefix, $m)) {
                        $effectivePrefix = $m[1] . '-' . $branchTag . '-' . $m[2];
                    } else {
                        $effectivePrefix = $branchTag . '-' . $normalizedPrefix;
                    }
                } else {
                    $effectivePrefix = $normalizedPrefix;
                }

                $startAlphabet = strtoupper($category->start_alphabet ?? 'A');
                $endAlphabet = strtoupper($category->end_alphabet ?? 'Z');
                $digitLength = (int) ($category->digit_length ?? 4);

                $existingInvoices = self::query()
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->where(function ($query) use ($categoryName, $effectivePrefix) {
                        $query->where('invoice_number', 'like', $effectivePrefix . '-%');
                        if ($effectivePrefix === '') {
                            $query->orWhere('sale_category', $categoryName);
                        }
                    })
                    ->pluck('invoice_number');

                $maxSequence = 0;
                foreach ($existingInvoices as $inv) {
                    $parsed = \App\Helpers\InvoiceHelper::extractSequence((string) $inv, $effectivePrefix, $startAlphabet, $digitLength);
                    if ($parsed !== null && $parsed > $maxSequence) {
                        $maxSequence = $parsed;
                    }
                }

                $nextSequence = $maxSequence + 1;
                $candidate = \App\Helpers\InvoiceHelper::getInvoiceNumber($effectivePrefix, $startAlphabet, $endAlphabet, $digitLength, $nextSequence);

                while (self::where('invoice_number', $candidate)->exists()) {
                    $nextSequence++;
                    $candidate = \App\Helpers\InvoiceHelper::getInvoiceNumber($effectivePrefix, $startAlphabet, $endAlphabet, $digitLength, $nextSequence);
                }

                return $candidate;
            }
        }

        $dateStr = now()->format('Ymd');
        $prefix = $branchTag !== ''
            ? 'INV-' . $branchTag . '-' . $dateStr . '-'
            : 'INV-' . $dateStr . '-';

        $lastSale = self::where('invoice_number', 'like', $prefix . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        $nextNumInt = $lastSale ? intval(substr($lastSale->invoice_number, -4)) + 1 : 1;
        $candidate = $prefix . str_pad((string) $nextNumInt, 4, '0', STR_PAD_LEFT);

        while (self::where('invoice_number', $candidate)->exists()) {
            $nextNumInt++;
            $candidate = $prefix . str_pad((string) $nextNumInt, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    public static function generateOperationalNumber(?int $branchId = null): string
    {
        $branchTag = self::resolveBranchInvoiceTag($branchId);
        $dateStr = now()->format('Ymd');
        $prefix = $branchTag !== ''
            ? 'OPR-' . $branchTag . '-' . $dateStr . '-'
            : 'OPR-' . $dateStr . '-';

        $lastSale = self::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        $nextNumInt = $lastSale ? intval(substr($lastSale->invoice_number, -4)) + 1 : 1;
        $candidate = $prefix . str_pad((string) $nextNumInt, 4, '0', STR_PAD_LEFT);

        while (self::where('invoice_number', $candidate)->exists()) {
            $nextNumInt++;
            $candidate = $prefix . str_pad((string) $nextNumInt, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    public function getPiutangAmount(): float
    {
        $journalEntries = JournalEntry::where('reference_type', 'Sales')
            ->where('reference_id', $this->id)
            ->get();

        $totalDebit = 0;
        $totalCredit = 0;

        $piutangAccount = \App\Helpers\AccountHelper::findByCode('111301001', $this->branch_id)
            ?? Account::where('code', '1-1200')
                ->when($this->branch_id, fn ($q) => $q->where('branch_id', $this->branch_id))
                ->first()
            ?? Account::where('code', '1-1200')->first();
        if ($piutangAccount) {
            foreach ($journalEntries as $je) {
                $items = JournalItem::where('journal_entry_id', $je->id)
                    ->where('account_id', $piutangAccount->id)
                    ->get();
                foreach ($items as $item) {
                    $totalDebit += floatval($item->debit);
                    $totalCredit += floatval($item->credit);
                }
            }
        }

        $remaining = max(0, $totalDebit - $totalCredit);
        if ($totalDebit > 0) {
            return $remaining;
        }

        if (str_contains(strtolower($this->payment_method), 'piutang') && !str_contains(strtolower($this->payment_method), 'lunas')) {
            return floatval($this->grand_total);
        }

        return 0;
    }

    /**
     * Resolve cashier name for receipts: prioritizes the user who opened the cash session.
     */
    public function getReceiptCashierNameAttribute(): string
    {
        return $this->cashSession?->user?->name
            ?? $this->creator?->name
            ?? $this->salesRep?->name
            ?? 'Kasir';
    }

    /**
     * Resolve sales rep display name(s) for receipts across header and line items.
     */
    public function getReceiptSalesRepNameAttribute(): ?string
    {
        $names = $this->items->isNotEmpty()
            ? $this->items
                ->map(fn ($item) => $item->salesRep?->name ?? $this->salesRep?->name)
                ->filter()
                ->unique()
                ->values()
            : collect([$this->salesRep?->name])->filter()->values();

        return $names->isNotEmpty() ? $names->implode(', ') : null;
    }

    /**
     * Determine whether this sale includes a cash payment or has cash change.
     */
    public function usesCashPayment(): bool
    {
        if ((int) ($this->change_amount ?? 0) > 0) {
            return true;
        }

        $method = strtolower((string) $this->payment_method);

        return str_contains($method, 'tunai')
            || str_contains($method, 'cash')
            || str_contains($method, 'kas');
    }

    /**
     * Build clean payment lines from relational sale_payments / PaymentMethod (never COA account names).
     *
     * @return array<int, array{name: string, amount: int|null}>
     */
    public function getReceiptPaymentLines(): array
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->with('paymentMethod.parent')->get();

        $lines = $payments
            ->map(function (SalePayment $payment): ?array {
                $amount = (int) ($payment->amount ?? 0);
                if ($amount <= 0) {
                    return null;
                }

                $rawName = trim((string) ($payment->display_label ?: ''));
                if ($rawName === '' || strtolower($rawName) === 'kas') {
                    $rawName = 'Cash';
                }

                return [
                    'name' => $rawName,
                    'amount' => $amount,
                ];
            })
            ->filter()
            ->values()
            ->all();

        if ($lines !== []) {
            return $lines;
        }

        $fallbackDisplay = trim((string) ($this->payment_method_display ?: 'Cash'));
        if (strtoupper($fallbackDisplay) === 'KAS') {
            $fallbackDisplay = 'Cash';
        }

        return [
            [
                'name' => $fallbackDisplay,
                'amount' => null,
            ],
        ];
    }

    /**
     * Resolve receipt header note; respect explicit empty header when branch ReceiptSetting exists.
     */
    public function resolveReceiptHeader(?ReceiptSetting $setting = null): ?string
    {
        if ($setting !== null) {
            $cfg = $setting->getCategoryConfig('struk');
            $configuredHeader = trim((string) ($cfg['header_text'] ?? $setting->header_text ?? ''));

            return $configuredHeader !== '' ? $configuredHeader : null;
        }

        return filled($this->branch?->receipt_header) ? $this->branch->receipt_header : null;
    }

    /**
     * Resolve receipt footer note; respect explicit empty footer when branch ReceiptSetting exists.
     */
    public function resolveReceiptFooter(?ReceiptSetting $setting = null): ?string
    {
        if ($setting !== null) {
            $cfg = $setting->getCategoryConfig('struk');
            $configuredFooter = trim((string) ($cfg['footer_text'] ?? $setting->footer_text ?? ''));

            return $configuredFooter !== '' ? $configuredFooter : null;
        }

        return filled($this->branch?->receipt_footer) ? $this->branch->receipt_footer : null;
    }
}
