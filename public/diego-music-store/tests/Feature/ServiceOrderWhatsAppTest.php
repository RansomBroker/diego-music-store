<?php

namespace Tests\Feature;

use App\Livewire\PosServiceManagement;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceOrderWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Branch $branchA;
    private Branch $branchB;
    private Customer $customer;
    private ServiceOrder $orderA;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);

        $this->branchA = Branch::create([
            'name' => 'Cabang A Service WA',
            'store_name' => 'Diego Music Cabang A',
            'phone' => '0561-111222',
            'fonnte_token' => 'TOKEN-CABANG-A',
            'fonnte_whatsapp_number' => '081111111111',
            'is_whatsapp_enabled' => true,
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang B Service WA',
            'store_name' => 'Diego Music Cabang B',
            'phone' => '0561-333444',
            'fonnte_token' => 'TOKEN-CABANG-B',
            'fonnte_whatsapp_number' => '082222222222',
            'is_whatsapp_enabled' => true,
            'is_active' => true,
        ]);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->sync([$this->branchA->id, $this->branchB->id]);
        $this->actingAs($this->owner);

        session(['pos_active_branch_id' => $this->branchA->id]);

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        $this->orderA = ServiceOrder::create([
            'ticket_code' => 'SVC-WA-0001',
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customer->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'device_name' => 'Gitar Akustik Yamaha F310',
            'technician_name' => 'Pak Joko',
            'status' => 'in_progress',
            'estimated_cost' => 150000,
            'total_cost' => 150000,
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_open_whatsapp_modal_prefills_phone_and_tracking_message(): void
    {
        $component = Livewire::test(PosServiceManagement::class)
            ->assertSee('Kirim WA')
            ->call('openWhatsAppModal', $this->orderA->id)
            ->assertSet('showWhatsAppModal', true)
            ->assertSet('waPhone', '081234567890');

        $message = (string) $component->get('waMessage');
        $this->assertStringContainsString('SVC-WA-0001', $message);
        $this->assertStringContainsString('Gitar Akustik Yamaha F310', $message);
        $this->assertStringContainsString('/track-service/SVC-WA-0001', $message);
        $this->assertStringContainsString('Diego Music Cabang A', $message);
    }

    public function test_branch_isolation_prevents_fallback_to_other_branch_fonnte_token(): void
    {
        Http::fake();

        // Nonaktifkan / kosongkan Fonnte Cabang A, sementara Cabang B tetap aktif & punya TOKEN-CABANG-B
        $this->branchA->update([
            'is_whatsapp_enabled' => false,
            'fonnte_token' => null,
        ]);

        $component = Livewire::test(PosServiceManagement::class)
            ->call('openWhatsAppModal', $this->orderA->id)
            ->call('sendWhatsAppMessage')
            ->assertSet('showWhatsAppModal', true)
            ->assertDispatched('toast');

        $errMsg = (string) $component->get('waErrorMessage');
        $this->assertStringContainsString('Periksa konfigurasi Fonnte', $errMsg);
        Http::assertNothingSent();
    }

    public function test_send_fails_when_fonnte_device_is_disconnected_and_keeps_modal_open(): void
    {
        Http::fake([
            'https://api.fonnte.com/device' => Http::response([
                'status' => true,
                'device' => '628111111111',
                'device_status' => 'disconnect',
            ], 200),
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $component = Livewire::test(PosServiceManagement::class)
            ->call('openWhatsAppModal', $this->orderA->id)
            ->set('waMessage', 'Pesan edit sebelum gagal')
            ->call('sendWhatsAppMessage')
            ->assertSet('showWhatsAppModal', true)
            ->assertSet('waMessage', 'Pesan edit sebelum gagal');

        $errMsg = (string) $component->get('waErrorMessage');
        $this->assertStringContainsString('Periksa konfigurasi Fonnte', $errMsg);

        Http::assertSent(fn ($req) => $req->url() === 'https://api.fonnte.com/device' && $req->header('Authorization')[0] === 'TOKEN-CABANG-A');
        Http::assertNotSent(fn ($req) => $req->url() === 'https://api.fonnte.com/send');
    }

    public function test_send_uses_edited_message_and_branch_specific_fonnte_token_when_connected(): void
    {
        Http::fake([
            'https://api.fonnte.com/device' => Http::response([
                'status' => true,
                'device' => '628111111111',
                'device_status' => 'connect',
                'quota' => 500,
            ], 200),
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'detail' => 'Terkirim',
            ], 200),
        ]);

        $editedMessage = "Halo Budi, unit Gitar F310 selesai!\nCek: " . $this->orderA->tracking_url;

        Livewire::test(PosServiceManagement::class)
            ->call('openWhatsAppModal', $this->orderA->id)
            ->set('waPhone', '081299998888')
            ->set('waMessage', $editedMessage)
            ->call('sendWhatsAppMessage')
            ->assertHasNoErrors()
            ->assertSet('showWhatsAppModal', false)
            ->assertSet('waErrorMessage', null);

        Http::assertSent(function ($req) use ($editedMessage) {
            if ($req->url() !== 'https://api.fonnte.com/send') {
                return false;
            }
            $data = $req->data();

            return ($req->header('Authorization')[0] ?? '') === 'TOKEN-CABANG-A'
                && ($data['target'] ?? '') === '081299998888'
                && ($data['message'] ?? '') === $editedMessage;
        });
    }
}

