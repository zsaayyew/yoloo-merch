<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FIN-FR-005, FIN-FR-007 | FIN-BR-002, 003, 004 | FIN-AT-003
 * Alur form transaksi manual ke controller. Tidak merender halaman. Memakai RefreshDatabase.
 */
class ManualOrderHttpTest extends TestCase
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

    private function actor(bool $owner = false): User
    {
        $user = new User();
        $user->setRelation('role', (new Role())->forceFill(['name' => $owner ? Role::OWNER : 'admin']));

        return $user;
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'channel' => OrderChannel::Whatsapp->value,
            'items' => [
                ['name' => 'Kaos komunitas', 'quantity' => 2, 'unit_price' => 25000, 'description' => 'Sablon depan'],
                ['name' => 'Stiker custom', 'quantity' => 1, 'unit_price' => 40000],
            ],
            'discount' => 10000,
            'additional_fee' => 5000,
            'notes' => 'Pesan via WhatsApp',
        ], $override);
    }

    private function formUrl(): string
    {
        return route('admin.orders.create');
    }

    public function test_admin_membuat_transaksi_manual_dan_total_dihitung_server_fin_at_003(): void
    {
        $response = $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload());

        $order = Order::first();
        $this->assertNotNull($order);

        $response->assertRedirect(route('admin.orders.show', $order))->assertSessionHas('success');

        // 2 x 25.000 + 1 x 40.000 = 90.000; diskon 10.000; biaya tambahan 5.000 => 85.000
        $this->assertSame(OrderType::Manual, $order->type);
        $this->assertSame(OrderChannel::Whatsapp, $order->channel);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(90000, $order->subtotal);
        $this->assertSame(85000, $order->total);
        $this->assertSame($this->customer->id, $order->customer_id);
        $this->assertSame(2, OrderItem::where('order_id', $order->id)->count());
    }

    public function test_total_dari_klien_diabaikan_karena_dihitung_ulang_di_server(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload(['total' => 1, 'subtotal' => 1]));

        $this->assertSame(85000, Order::first()->total);
    }

    public function test_dp_dan_catatan_pembayaran_tersimpan(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload([
                'agreed_dp_amount' => 40000,
                'payment_terms_note' => 'DP dulu, lunas saat ambil',
            ]));

        $order = Order::first();
        $this->assertSame(40000, $order->agreed_dp_amount);
        $this->assertSame('DP dulu, lunas saat ambil', $order->payment_terms_note);
    }

    public function test_owner_juga_boleh_membuat_transaksi_manual(): void
    {
        $this->actingAs($this->actor(true))
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload())
            ->assertSessionHas('success');

        $this->assertSame(1, Order::count());
    }

    public function test_tanpa_item_gagal_validasi_dan_tidak_membuat_apa_pun(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload(['items' => []]))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
    }

    public function test_item_dengan_kuantitas_nol_atau_nama_kosong_gagal_validasi(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload([
                'items' => [['name' => '', 'quantity' => 0, 'unit_price' => 1000]],
            ]))
            ->assertSessionHasErrors(['items.0.name', 'items.0.quantity']);

        $this->assertSame(0, Order::count());
    }

    public function test_pelanggan_yang_tidak_ada_gagal_validasi(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload(['customer_id' => 999999]))
            ->assertSessionHasErrors('customer_id');

        $this->assertSame(0, Order::count());
    }

    public function test_pelanggan_nonaktif_ditolak_dengan_pesan(): void
    {
        $this->customer->update(['is_active' => false]);

        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload())
            ->assertRedirect($this->formUrl())
            ->assertSessionHas('error');

        $this->assertStringContainsString('nonaktif', (string) session('error'));
        $this->assertSame(0, Order::count());
    }

    public function test_kanal_website_ditolak_untuk_transaksi_manual(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload(['channel' => OrderChannel::Website->value]))
            ->assertSessionHas('error');

        $this->assertStringContainsString('di luar website', (string) session('error'));
        $this->assertSame(0, Order::count());
    }

    public function test_diskon_melebihi_subtotal_ditolak_dan_form_tetap_terisi(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload(['discount' => 100000]))
            ->assertRedirect($this->formUrl())
            ->assertSessionHas('error')
            ->assertSessionHasInput('notes', 'Pesan via WhatsApp');

        $this->assertStringContainsString('tidak boleh melebihi subtotal', (string) session('error'));
        $this->assertSame(0, Order::count());
    }

    public function test_dp_melebihi_total_ditolak(): void
    {
        $this->actingAs($this->actor())
            ->from($this->formUrl())
            ->post(route('admin.orders.store'), $this->payload(['agreed_dp_amount' => 85001]))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
    }

    public function test_nomor_transaksi_manual_berurutan(): void
    {
        $url = route('admin.orders.store');

        $this->actingAs($this->actor())->from($this->formUrl())->post($url, $this->payload());
        $this->actingAs($this->actor())->from($this->formUrl())->post($url, $this->payload());

        $prefix = 'MAN-'.now()->format('ymd').'-';
        $this->assertSame([$prefix.'0001', $prefix.'0002'], Order::orderBy('id')->pluck('code')->all());
    }
}
