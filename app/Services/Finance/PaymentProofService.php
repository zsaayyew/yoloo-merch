<?php

namespace App\Services\Finance;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethodConfiguration;
use App\Models\PaymentProof;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentProofService
{
    private const MAXIMUM_FILE_SIZE = 10 * 1024 * 1024;

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public function __construct(
        private readonly PaymentService $payments,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function submit(Order $order, UploadedFile $file): PaymentProof
    {
        $mimeType = $file->getMimeType();
        $sizeBytes = $file->getSize();

        if (! isset(self::ALLOWED_MIME_TYPES[$mimeType]) || $sizeBytes === false || $sizeBytes > self::MAXIMUM_FILE_SIZE) {
            throw new FinanceRuleException('Bukti harus berupa JPG, PNG, atau PDF dengan ukuran maksimal 10 MB.');
        }

        $storedPath = null;

        try {
            return DB::transaction(function () use ($order, $file, $mimeType, $sizeBytes, &$storedPath): PaymentProof {
                $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

                $this->assertCanSubmitProof($lockedOrder);

                if ($lockedOrder->paymentProofs()->whereNull('reviewed_at')->exists()) {
                    throw new FinanceRuleException('Bukti pembayaran sedang menunggu verifikasi admin.');
                }

                $configuration = PaymentMethodConfiguration::query()
                    ->where('method', PaymentMethodConfiguration::METHOD_QRIS)
                    ->where('is_active', true)
                    ->whereNotNull('qr_image_path')
                    ->exists();

                if (! $configuration) {
                    throw new FinanceRuleException('Pembayaran online belum tersedia. Silakan pilih Bayar nanti / saat pickup.');
                }

                $extension = self::ALLOWED_MIME_TYPES[$mimeType];
                $storedPath = $file->storeAs(
                    'payment-proofs',
                    Str::random(48).'.'.$extension,
                    'local',
                );

                if (! $storedPath) {
                    throw new FinanceRuleException('Bukti pembayaran gagal disimpan. Silakan coba lagi.');
                }

                return PaymentProof::create([
                    'order_id' => $lockedOrder->getKey(),
                    'original_name' => $this->safeOriginalName($file->getClientOriginalName()),
                    'stored_path' => $storedPath,
                    'mime_type' => $mimeType,
                    'size_bytes' => $sizeBytes,
                    'submitted_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function verify(
        PaymentProof $proof,
        int $amount,
        string $paymentDate,
        ?string $reference,
        User $actor,
    ): PaymentProof {
        return DB::transaction(function () use ($proof, $amount, $paymentDate, $reference, $actor): PaymentProof {
            $order = Order::query()->whereKey($proof->order_id)->lockForUpdate()->firstOrFail();
            $lockedProof = PaymentProof::query()->whereKey($proof->getKey())->lockForUpdate()->firstOrFail();

            $this->assertPending($lockedProof);
            $this->assertCanSubmitProof($order);

            $payment = $this->payments->record(
                $order,
                $amount,
                $paymentDate,
                $reference,
                'Pembayaran diverifikasi dari bukti yang diunggah pelanggan.',
                Payment::METHOD_QRIS,
                'payment-proof-'.$lockedProof->getKey(),
                $actor,
            );

            $lockedProof->update([
                'payment_id' => $payment->getKey(),
                'reviewed_by_user_id' => $actor->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->auditLogger->log('payment_proof.verified', $lockedProof, null, [
                'order_id' => $order->getKey(),
                'payment_id' => $payment->getKey(),
                'amount' => $payment->amount,
            ]);

            return $lockedProof->refresh()->load(['payment', 'reviewedBy']);
        });
    }

    public function reject(PaymentProof $proof, string $reason, User $actor): PaymentProof
    {
        $cleanReason = trim($reason);

        if ($cleanReason === '') {
            throw new FinanceRuleException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($proof, $cleanReason, $actor): PaymentProof {
            $order = Order::query()->whereKey($proof->order_id)->lockForUpdate()->firstOrFail();
            $lockedProof = PaymentProof::query()->whereKey($proof->getKey())->lockForUpdate()->firstOrFail();

            $this->assertPending($lockedProof);

            $lockedProof->update([
                'reviewed_by_user_id' => $actor->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            $this->auditLogger->log('payment_proof.rejected', $lockedProof, $cleanReason, [
                'order_id' => $order->getKey(),
                'proof_id' => $lockedProof->getKey(),
            ]);

            return $lockedProof->refresh()->load('reviewedBy');
        });
    }

    public function download(PaymentProof $proof): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($proof->stored_path), 404);

        return Storage::disk('local')->download($proof->stored_path, $proof->original_name, [
            'Content-Type' => $proof->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function assertCanSubmitProof(Order $order): void
    {
        if ($order->type !== OrderType::Direct) {
            throw new FinanceRuleException('Pembayaran online hanya tersedia untuk order langsung dari website.');
        }

        if ($order->status === OrderStatus::Cancelled) {
            throw new FinanceRuleException('Pesanan yang dibatalkan tidak dapat menerima bukti pembayaran.');
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            throw new FinanceRuleException('Pesanan ini sudah lunas.');
        }
    }

    private function assertPending(PaymentProof $proof): void
    {
        if (! $proof->isPending()) {
            throw new FinanceRuleException('Bukti pembayaran ini sudah ditinjau.');
        }
    }

    private function safeOriginalName(string $filename): string
    {
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[\x00-\x1F\x7F]/u', '', $filename) ?: 'bukti-pembayaran';

        return Str::limit($filename, 250, '');
    }
}
