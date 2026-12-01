<?php

declare(strict_types=1);

namespace Tests\Feature\Ordering;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Http\Controllers\PublicSite\Ordering\CheckoutController;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethodConfiguration;
use App\Models\PaymentProof;
use App\Services\Ordering\CartService;
use App\Services\Ordering\OrderSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_payment_page_displays_order_total_from_database(): void
    {
        $order = $this->createDirectOrder(175000);
        $this->enableQris();

        $this->withSession([CheckoutController::SESSION_ORDER_CODES => [$order->code]])
            ->get(route('orders.payment', $order->code))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Rp175.000')
            ->assertSee('Total ini masih estimasi')
            ->assertSee('YOLOO Merch');
    }

    public function test_valid_payment_proof_is_saved_privately_and_returns_to_success_page(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $order = $this->createDirectOrder(120000);
        $this->enableQris();

        $this->withSession([CheckoutController::SESSION_ORDER_CODES => [$order->code]])
            ->from(route('orders.payment', $order->code))
            ->post(route('orders.payment.proofs.store', $order->code), [
                'proof' => UploadedFile::fake()->image('bukti-pembayaran.png'),
            ])
            ->assertRedirect(route('orders.success', $order->code))
            ->assertSessionHas('success', 'Bukti pembayaran diterima, menunggu verifikasi admin.');

        $proof = PaymentProof::query()->where('order_id', $order->getKey())->firstOrFail();

        $this->assertSame('image/png', $proof->mime_type);
        $this->assertNotSame('bukti-pembayaran.png', $proof->stored_path);
        Storage::disk('local')->assertExists($proof->stored_path);
        Storage::disk('public')->assertMissing($proof->stored_path);
    }

    public function test_invalid_payment_proof_format_is_rejected(): void
    {
        Storage::fake('local');
        $order = $this->createDirectOrder(120000);
        $this->enableQris();

        $this->withSession([CheckoutController::SESSION_ORDER_CODES => [$order->code]])
            ->from(route('orders.payment', $order->code))
            ->post(route('orders.payment.proofs.store', $order->code), [
                'proof' => UploadedFile::fake()->create('bukti.txt', 12, 'text/plain'),
            ])
            ->assertSessionHasErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
        Storage::disk('local')->assertDirectoryEmpty('payment-proofs');
    }

    public function test_payment_proof_larger_than_ten_megabytes_is_rejected(): void
    {
        Storage::fake('local');
        $order = $this->createDirectOrder(120000);
        $this->enableQris();

        $this->withSession([CheckoutController::SESSION_ORDER_CODES => [$order->code]])
            ->from(route('orders.payment', $order->code))
            ->post(route('orders.payment.proofs.store', $order->code), [
                'proof' => UploadedFile::fake()->image('bukti.png')->size(10241),
            ])
            ->assertSessionHasErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
        Storage::disk('local')->assertDirectoryEmpty('payment-proofs');
    }

    public function test_customer_without_the_order_session_cannot_open_payment_page(): void
    {
        $order = $this->createDirectOrder(90000);

        $this->get(route('orders.payment', $order->code))->assertNotFound();
    }

    public function test_payment_later_keeps_the_existing_session_protected_success_page(): void
    {
        $order = $this->createDirectOrder(90000);

        $this->withSession([CheckoutController::SESSION_ORDER_CODES => [$order->code]])
            ->get(route('orders.success', $order->code))
            ->assertOk()
            ->assertSee('Pesanan berhasil dikirim');
    }

    public function test_checkout_submission_redirects_to_the_payment_page(): void
    {
        $order = $this->createDirectOrder(90000);
        $cart = $this->mock(CartService::class);
        $cart->shouldReceive('current')->once()->andReturn(null);

        $submission = $this->mock(OrderSubmissionService::class);
        $submission->shouldReceive('submit')->once()->andReturn($order);
        $submission->shouldReceive('sendReceipt')->once()->with($order, null);

        $this->withSession([
            'ordering.checkout_customer' => ['name' => 'Nadia Putri'],
            'ordering.checkout_seen_prices' => [],
        ])->post(route('checkout.submit'), [
            'submission_token' => str_repeat('a', 64),
            'agreement' => '1',
        ])->assertRedirect(route('orders.payment', $order->code));
    }

    public function test_custom_order_does_not_get_the_direct_order_payment_page(): void
    {
        $order = $this->createDirectOrder(90000);
        $order->update(['type' => OrderType::Custom]);

        $this->withSession([CheckoutController::SESSION_ORDER_CODES => [$order->code]])
            ->get(route('orders.payment', $order->code))
            ->assertNotFound();
    }

    private function createDirectOrder(int $total): Order
    {
        $customer = Customer::create([
            'name' => 'Nadia Putri',
            'whatsapp_number' => '628'.fake()->unique()->numerify('##########'),
            'is_active' => true,
        ]);

        $order = Order::create([
            'code' => 'WEB-'.now()->format('ymd').'-'.fake()->unique()->numerify('####'),
            'customer_id' => $customer->getKey(),
            'type' => OrderType::Direct,
            'channel' => OrderChannel::Website,
            'status' => OrderStatus::AwaitingConfirmation,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => $total,
            'total' => $total,
            'estimated_total' => $total,
            'ordered_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->getKey(),
            'product_name_snapshot' => 'Pin Bulat',
            'options_snapshot' => [],
            'quantity' => 1,
            'price_model' => 'fixed',
            'unit_price' => $total,
            'subtotal' => $total,
            'price_status' => 'estimate',
        ]);

        return $order;
    }

    private function enableQris(): void
    {
        PaymentMethodConfiguration::create([
            'method' => PaymentMethodConfiguration::METHOD_QRIS,
            'label' => 'QRIS YOLOO Merch',
            'is_active' => true,
            'qr_image_path' => 'payment-settings/qris.png',
            'instructions' => 'Pindai kode QRIS ini.',
        ]);
    }
}
