<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\Finance\FinanceRuleException;
use App\Services\Sales\ManualTransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FIN-FR-011 | FIN-BR-009 - Nonaktifkan dan aktifkan kembali pelanggan.
 * Tidak merender halaman. Memakai RefreshDatabase.
 */
class CustomerStatusTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureUserIsActive::class);

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'whatsapp_number' => '6281234567890',
            'is_active' => true,
        ]);
    }

    private function actor(bool $owner): User
    {
        $user = new User();
        $user->setRelation('role', (new Role())->forceFill(['name' => $owner ? Role::OWNER : 'admin']));

        return $user;
    }

    public function test_admin_menonaktifkan_pelanggan_aktif(): void
    {
        $showUrl = route('admin.customers.show', $this->customer);

        $this->actingAs($this->actor(false))
            ->from($showUrl)
            ->patch(route('admin.customers.status.update', $this->customer))
            ->assertRedirect($showUrl)
            ->assertSessionHas('success');

        $this->assertFalse($this->customer->fresh()->is_active);
    }

    public function test_pelanggan_nonaktif_diaktifkan_kembali(): void
    {
        $this->customer->update(['is_active' => false]);

        $this->actingAs($this->actor(true))
            ->from(route('admin.customers.show', $this->customer))
            ->patch(route('admin.customers.status.update', $this->customer))
            ->assertSessionHas('success');

        $this->assertTrue($this->customer->fresh()->is_active);
    }

    public function test_menonaktifkan_tidak_menghapus_pelanggan_maupun_riwayatnya(): void
    {
        $this->actingAs($this->actor(false))
            ->patch(route('admin.customers.status.update', $this->customer));

        $this->assertSame(1, Customer::count());
        $this->assertNotNull(Customer::find($this->customer->id));
    }

    public function test_pelanggan_nonaktif_tidak_bisa_dipakai_untuk_transaksi_manual_baru(): void
    {
        $this->actingAs($this->actor(false))
            ->patch(route('admin.customers.status.update', $this->customer));

        try {
            app(ManualTransactionService::class)->create(
                $this->customer->fresh(),
                [['name' => 'Kaos', 'quantity' => 1, 'unit_price' => 50000]],
            );
            $this->fail('Transaksi untuk pelanggan nonaktif seharusnya ditolak.');
        } catch (FinanceRuleException $e) {
            $this->assertStringContainsString('nonaktif', $e->getMessage());
        }

        $this->assertSame(0, Order::count());
    }

    public function test_pelanggan_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->actor(false))
            ->patch('/admin/customers/999999/status')
            ->assertNotFound();
    }
}
