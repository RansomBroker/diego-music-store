<?php

namespace Tests\Feature;

use App\Livewire\Pos\PaymentModal;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosPaymentModalOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_methods_dropdown_prioritizes_cash_qris_transfer_then_remaining(): void
    {
        PaymentMethod::create(['code' => 'cash', 'name' => 'Cash', 'is_active' => true]);
        PaymentMethod::create(['code' => 'debit_card', 'name' => 'Debit Card', 'is_active' => true]);
        PaymentMethod::create(['code' => 'credit', 'name' => 'Piutang', 'is_active' => true]);
        PaymentMethod::create(['code' => 'voucher', 'name' => 'Voucher', 'is_active' => true]);
        PaymentMethod::create(['code' => 'qris', 'name' => 'QRIS', 'is_active' => true]);
        PaymentMethod::create(['code' => 'transfer', 'name' => 'Transfer', 'is_active' => true]);

        $component = Livewire::test(PaymentModal::class, ['grandTotal' => 100000]);
        $codes = $component->instance()->paymentMethods
            ->whereNull('parent_id')
            ->pluck('code')
            ->values()
            ->all();

        $this->assertSame(['cash', 'qris', 'transfer', 'debit_card', 'credit', 'voucher'], $codes);
    }
}

