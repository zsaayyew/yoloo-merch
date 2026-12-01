<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addSiteManagementColumns();
        $this->addFinanceColumns();
    }

    private function addSiteManagementColumns(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('site_settings', 'key')) $table->string('key', 120)->nullable()->unique();
            if (! Schema::hasColumn('site_settings', 'value')) $table->longText('value')->nullable();
            if (! Schema::hasColumn('site_settings', 'label')) $table->string('label', 160)->nullable();
            if (! Schema::hasColumn('site_settings', 'group')) $table->string('group', 80)->default('general');
            if (! Schema::hasColumn('site_settings', 'value_type')) $table->string('value_type', 30)->default('text');
            if (! Schema::hasColumn('site_settings', 'is_public')) $table->boolean('is_public')->default(false);
            if (! Schema::hasColumn('site_settings', 'updated_by_user_id')) $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('site_contents', function (Blueprint $table): void {
            if (! Schema::hasColumn('site_contents', 'key')) $table->string('key', 120)->nullable()->unique();
            if (! Schema::hasColumn('site_contents', 'title')) $table->string('title', 180)->nullable();
            if (! Schema::hasColumn('site_contents', 'body')) $table->longText('body')->nullable();
            if (! Schema::hasColumn('site_contents', 'status')) $table->string('status', 20)->default('draft')->index();
            if (! Schema::hasColumn('site_contents', 'updated_by_user_id')) $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('media', function (Blueprint $table): void {
            if (! Schema::hasColumn('media', 'name')) $table->string('name', 180)->nullable();
            if (! Schema::hasColumn('media', 'disk')) $table->string('disk', 40)->default('public');
            if (! Schema::hasColumn('media', 'path')) $table->string('path')->nullable();
            if (! Schema::hasColumn('media', 'mime_type')) $table->string('mime_type', 100)->nullable();
            if (! Schema::hasColumn('media', 'size_bytes')) $table->unsignedBigInteger('size_bytes')->nullable();
            if (! Schema::hasColumn('media', 'alt_text')) $table->string('alt_text', 180)->nullable();
            if (! Schema::hasColumn('media', 'status')) $table->string('status', 20)->default('active')->index();
            if (! Schema::hasColumn('media', 'uploaded_by_user_id')) $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('media', 'archived_at')) $table->timestamp('archived_at')->nullable();
        });
    }

    private function addFinanceColumns(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'internal_notes')) $table->text('internal_notes')->nullable();
            if (! Schema::hasColumn('orders', 'created_by_user_id')) $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('orders', 'updated_by_user_id')) $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'order_id')) $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            if (! Schema::hasColumn('payments', 'paid_at')) $table->dateTime('paid_at')->nullable();
            if (! Schema::hasColumn('payments', 'amount')) $table->unsignedBigInteger('amount')->default(0);
            if (! Schema::hasColumn('payments', 'method_code')) $table->string('method_code', 20)->default('qris');
            if (! Schema::hasColumn('payments', 'reference')) $table->string('reference', 150)->nullable();
            if (! Schema::hasColumn('payments', 'notes')) $table->text('notes')->nullable();
            if (! Schema::hasColumn('payments', 'status')) $table->string('status', 20)->default('valid')->index();
            if (! Schema::hasColumn('payments', 'void_reason')) $table->text('void_reason')->nullable();
            if (! Schema::hasColumn('payments', 'voided_by_user_id')) $table->foreignId('voided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('payments', 'voided_at')) $table->dateTime('voided_at')->nullable();
            if (! Schema::hasColumn('payments', 'recorded_by_user_id')) $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('refunds', function (Blueprint $table): void {
            if (! Schema::hasColumn('refunds', 'order_id')) $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            if (! Schema::hasColumn('refunds', 'payment_id')) $table->foreignId('payment_id')->nullable()->constrained('payments')->restrictOnDelete();
            if (! Schema::hasColumn('refunds', 'refunded_at')) $table->dateTime('refunded_at')->nullable();
            if (! Schema::hasColumn('refunds', 'amount')) $table->unsignedBigInteger('amount')->default(0);
            if (! Schema::hasColumn('refunds', 'method_code')) $table->string('method_code', 30)->default('manual');
            if (! Schema::hasColumn('refunds', 'reference')) $table->string('reference', 150)->nullable();
            if (! Schema::hasColumn('refunds', 'reason')) $table->text('reason')->nullable();
            if (! Schema::hasColumn('refunds', 'status')) $table->string('status', 20)->default('completed')->index();
            if (! Schema::hasColumn('refunds', 'recorded_by_user_id')) $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('payment_method_configurations', function (Blueprint $table): void {
            if (! Schema::hasColumn('payment_method_configurations', 'method_code')) $table->string('method_code', 20)->default('qris')->unique();
            if (! Schema::hasColumn('payment_method_configurations', 'qris_identifier')) $table->string('qris_identifier', 180)->nullable();
            if (! Schema::hasColumn('payment_method_configurations', 'media_path')) $table->string('media_path')->nullable();
            if (! Schema::hasColumn('payment_method_configurations', 'instruction_text')) $table->text('instruction_text')->nullable();
            if (! Schema::hasColumn('payment_method_configurations', 'is_active')) $table->boolean('is_active')->default(true)->index();
            if (! Schema::hasColumn('payment_method_configurations', 'updated_by_user_id')) $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'order_id')) $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            if (! Schema::hasColumn('invoices', 'invoice_number')) $table->string('invoice_number', 50)->nullable()->unique();
            if (! Schema::hasColumn('invoices', 'issued_at')) $table->dateTime('issued_at')->nullable();
            if (! Schema::hasColumn('invoices', 'due_at')) $table->date('due_at')->nullable();
            if (! Schema::hasColumn('invoices', 'status')) $table->string('status', 20)->default('issued')->index();
            if (! Schema::hasColumn('invoices', 'revises_invoice_id')) $table->foreignId('revises_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            if (! Schema::hasColumn('invoices', 'cancelled_by_user_id')) $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('invoices', 'cancelled_at')) $table->dateTime('cancelled_at')->nullable();
            if (! Schema::hasColumn('invoices', 'cancellation_reason')) $table->text('cancellation_reason')->nullable();
            if (! Schema::hasColumn('invoices', 'pdf_file_path')) $table->string('pdf_file_path')->nullable();
            if (! Schema::hasColumn('invoices', 'terms')) $table->text('terms')->nullable();
            if (! Schema::hasColumn('invoices', 'issued_by_user_id')) $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('invoice_snapshots', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoice_snapshots', 'invoice_id')) $table->foreignId('invoice_id')->nullable()->unique()->constrained('invoices')->cascadeOnDelete();
            if (! Schema::hasColumn('invoice_snapshots', 'snapshot')) $table->json('snapshot')->nullable();
        });

        Schema::table('expense_categories', function (Blueprint $table): void {
            if (! Schema::hasColumn('expense_categories', 'name')) $table->string('name', 100)->nullable()->unique();
            if (! Schema::hasColumn('expense_categories', 'kind')) $table->string('kind', 20)->default('operational')->index();
            if (! Schema::hasColumn('expense_categories', 'is_active')) $table->boolean('is_active')->default(true)->index();
        });

        Schema::table('expenses', function (Blueprint $table): void {
            if (! Schema::hasColumn('expenses', 'expense_date')) $table->date('expense_date')->nullable()->index();
            if (! Schema::hasColumn('expenses', 'kind')) $table->string('kind', 20)->default('operational')->index();
            if (! Schema::hasColumn('expenses', 'expense_category_id')) $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->restrictOnDelete();
            if (! Schema::hasColumn('expenses', 'item_name')) $table->string('item_name', 180)->nullable();
            if (! Schema::hasColumn('expenses', 'quantity')) $table->decimal('quantity', 12, 2)->default(1);
            if (! Schema::hasColumn('expenses', 'unit_price')) $table->unsignedBigInteger('unit_price')->default(0);
            if (! Schema::hasColumn('expenses', 'total_amount')) $table->unsignedBigInteger('total_amount')->default(0);
            if (! Schema::hasColumn('expenses', 'supplier')) $table->string('supplier', 150)->nullable();
            if (! Schema::hasColumn('expenses', 'notes')) $table->text('notes')->nullable();
            if (! Schema::hasColumn('expenses', 'receipt_path')) $table->string('receipt_path')->nullable();
            if (! Schema::hasColumn('expenses', 'created_by_user_id')) $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('expenses', 'archived_at')) $table->dateTime('archived_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        // These columns complete the original empty tables; leave the shared tables intact.
        foreach ([
            'site_settings' => ['key', 'value', 'label', 'group', 'value_type', 'is_public', 'updated_by_user_id'],
            'site_contents' => ['key', 'title', 'body', 'status', 'updated_by_user_id'],
            'media' => ['name', 'disk', 'path', 'mime_type', 'size_bytes', 'alt_text', 'status', 'uploaded_by_user_id', 'archived_at'],
            'orders' => ['internal_notes', 'created_by_user_id', 'updated_by_user_id'],
            'payments' => ['order_id', 'paid_at', 'amount', 'method_code', 'reference', 'notes', 'status', 'void_reason', 'voided_by_user_id', 'voided_at', 'recorded_by_user_id'],
            'refunds' => ['order_id', 'payment_id', 'refunded_at', 'amount', 'method_code', 'reference', 'reason', 'status', 'recorded_by_user_id'],
            'payment_method_configurations' => ['method_code', 'qris_identifier', 'media_path', 'instruction_text', 'is_active', 'updated_by_user_id'],
            'invoices' => ['order_id', 'invoice_number', 'issued_at', 'due_at', 'status', 'revises_invoice_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason', 'pdf_file_path', 'terms', 'issued_by_user_id'],
            'invoice_snapshots' => ['invoice_id', 'snapshot'],
            'expense_categories' => ['name', 'kind', 'is_active'],
            'expenses' => ['expense_date', 'kind', 'expense_category_id', 'item_name', 'quantity', 'unit_price', 'total_amount', 'supplier', 'notes', 'receipt_path', 'created_by_user_id', 'archived_at'],
        ] as $table => $columns) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                    foreach ($columns as $column) {
                        if (Schema::hasColumn($table, $column)) $blueprint->dropColumn($column);
                    }
                });
            }
        }
    }
};
