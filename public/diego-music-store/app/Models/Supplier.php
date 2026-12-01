<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    public const STATUS_SUPPLIER = 'SUPPLIER';
    public const STATUS_VENDOR = 'VENDOR';

    public const PAYABLE_CODE_TRADE = '211101001';
    public const PAYABLE_CODE_OTHER = '211601001';
    public const PAYABLE_CODE_SHIPPING = '211601002';

    protected $fillable = [
        'name',
        'status',
        'payable_account_code',
        'contact_person',
        'phone',
        'email',
        'address',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'outstanding_debt',
    ];

    protected $casts = [
        'outstanding_debt' => 'decimal:2',
    ];

    /**
     * @return array<string, string>
     */
    public static function vendorPayableAccountOptions(): array
    {
        return [
            self::PAYABLE_CODE_OTHER => self::PAYABLE_CODE_OTHER . ' - HUTANG LAIN LAIN',
            self::PAYABLE_CODE_SHIPPING => self::PAYABLE_CODE_SHIPPING . ' - HUTANG ONGKIR',
        ];
    }

    public function isVendor(): bool
    {
        return strtoupper((string) $this->status) === self::STATUS_VENDOR;
    }

    public function resolvePayableAccountCode(): string
    {
        if ($this->isVendor()) {
            $code = trim((string) ($this->payable_account_code ?? ''));
            if (array_key_exists($code, self::vendorPayableAccountOptions())) {
                return $code;
            }

            return self::PAYABLE_CODE_OTHER;
        }

        return self::PAYABLE_CODE_TRADE;
    }

    public function resolvePayableAccountName(): string
    {
        return match ($this->resolvePayableAccountCode()) {
            self::PAYABLE_CODE_SHIPPING => 'HUTANG ONGKIR',
            self::PAYABLE_CODE_OTHER => 'HUTANG LAIN LAIN',
            default => 'HUTANG DAGANG',
        };
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
