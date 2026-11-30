<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel   : expenses
 * Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
 * Catatan : pengeluaran (FIN-FR-012). Uang dalam Rupiah tanpa desimal.
 *           - material_purchase : rincian bahan di kolom items (JSON), total dihitung server.
 *           - operating         : total diisi langsung, items kosong.
 *           Penghapusan bersifat soft delete, wajib beralasan, dan hanya Owner (Master PRD bab 11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('type', 30);                           // ExpenseType (sama dengan jenis kategori)
            $table->date('expense_date');
            $table->string('title', 150);
            $table->string('supplier', 100)->nullable();
            $table->json('items')->nullable();                    // [{name, quantity, unit, unit_price, subtotal}]
            $table->unsignedBigInteger('total_amount');
            $table->text('notes')->nullable();

            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('deletion_reason')->nullable();
            $table->foreignId('deleted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['type', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
