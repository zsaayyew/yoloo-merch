<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel   : payment_method_configurations
 * Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
 * Catatan : pengaturan metode pembayaran (FIN-FR-020). Saat ini dipakai untuk QRIS (method = "qris").
 *           Satu baris per metode. Hanya Owner yang boleh mengubah (PaymentMethodConfigurationPolicy).
 *           Gambar QRIS disimpan di disk "public" (folder payment-settings).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_method_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('method', 30)->unique();               // qris
            $table->string('label', 50);                          // nama tampilan, misalnya "QRIS"
            $table->boolean('is_active')->default(false);
            $table->string('account_name', 100)->nullable();      // nama merchant / penerima
            $table->string('account_identifier', 100)->nullable(); // NMID atau nomor rekening (opsional)
            $table->string('qr_image_path')->nullable();          // path gambar QR di disk public
            $table->text('instructions')->nullable();             // petunjuk pembayaran untuk pelanggan
            $table->foreignId('updated_by_user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_method_configurations');
    }
};
