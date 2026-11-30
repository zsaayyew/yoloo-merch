<?php

declare(strict_types=1);

namespace Tests\Feature\Ordering;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_verification_records_payment_through_fin_and_audits_the_action(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createDirectOrder(150000);
        $proof = $this->createProof($order);

        $this->actingAs($admin)
            ->post(route('admin.orders.payment-proofs.verify', [$order, $proof]), [
                'amount' => 50000,
                'payment_date' => now()->toDateString(),
                'reference' => 'QR-987654',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $proof->refresh();
        $order->refresh();

        $this->assertDatabaseHas('payments', [
            'id' => $proof->payment_id,
            'order_id' => $order->getKey(),
            'amount' => 50000,
            'method' => 'qris',
            'reference' => 'QR-987654',
            'status' => PaymentRecordStatus::Valid->value,
            'recorded_by_user_id' => $admin->getKey(),
        ]);
        $this->assertSame(PaymentStatus::PartiallyPaid, $order->payment_status);
        $this->assertSame('Terverifikasi', $proof->statusLabel());
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->getKey(),
            'action' => 'payment_proof.verified',
            'subject_type' => $proof->getMorphClass(),
            'subject_id' => $proof->getKey(),
        ]);
    }

    public function test_admin_rejection_saves_reason_and_audits_the_action(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createDirectOrder(150000);
        $proof = $this->createProof($order);

        $this->actingAs($admin)
            ->post(route('admin.orders.payment-proofs.reject', [$order, $proof]), [
                'reason' => 'Nominal pada bukti tidak sesuai.',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $proof->refresh();

        $this->assertSame('Ditolak', $proof->statusLabel());
        $this->assertSame('Nominal pada bukti tidak sesuai.', $proof->rejection_reason);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->getKey(),
            'action' => 'payment_proof.rejected',
            'reason' => 'Nominal pada bukti tidak sesuai.',
            'subject_id' => $proof->getKey(),
        ]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_order_detail_displays_pending_proof_and_review_controls(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createDirectOrder(150000);
        $this->createProof($order);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Bukti pembayaran pelanggan')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Unduh bukti')
            ->assertSee('Verifikasi pembayaran')
            ->assertSee('Tolak bukti');
    }

    public function test_payment_proof_download_requires_an_authenticated_admin(): void
    {
        Storage::fake('local');
        $order = $this->createDirectOrder(150000);
        $proof = $this->createProof($order);
        Storage::disk('local')->put($proof->stored_path, 'example proof file');

        $this->get(route('admin.orders.payment-proofs.download', [$order, $proof]))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($this->createAdmin())
            ->get(route('admin.orders.payment-proofs.download', [$order, $proof]))
            ->assertDownload('bukti-pembayaran.png');
    }

    public function test_admin_cannot_open_a_proof_attached_to_another_order(): void
    {
        $admin = $this->createAdmin();
        $firstOrder = $this->createDirectOrder(100000);
        $otherOrder = $this->createDirectOrder(80000);
        $proof = $this->createProof($otherOrder);

        $this->actingAs($admin)
            ->get(route('admin.orders.payment-proofs.download', [$firstOrder, $proof]))
            ->assertNotFound();
    }

    private function createAdmin(): User
    {
        $role = Role::create(['name' => Role::ADMIN, 'label' => 'Admin']);

        return User::factory()->create([
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);
    }

    private function createDirectOrder(int $total): Order
    {
        $customer = Customer::create([
            'name' => 'Nadia Putri',
            'whatsapp_number' => '628'.fake()->unique()->numerify('##########'),
            'is_active' => true,
        ]);

        return Order::create([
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
    }

    private function createProof(Order $order): PaymentProof
    {
        return PaymentProof::create([
            'order_id' => $order->getKey(),
            'original_name' => 'bukti-pembayaran.png',
            'stored_path' => 'payment-proofs/'.fake()->unique()->numerify('########').'.png',
            'mime_type' => 'image/png',
            'size_bytes' => 1024,
            'submitted_at' => now(),
        ]);
    }
}
