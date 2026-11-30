<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        Schema::table('order_status_histories', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_status_histories', 'order_id')) {
                $table->foreignId('order_id')->nullable()->after('id')->constrained('orders')->restrictOnDelete();
            }
            if (! Schema::hasColumn('order_status_histories', 'previous_status')) {
                $table->string('previous_status')->nullable();
            }
            if (! Schema::hasColumn('order_status_histories', 'new_status')) {
                $table->string('new_status')->nullable();
            }
            if (! Schema::hasColumn('order_status_histories', 'changed_by_user_id')) {
                $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('order_status_histories', 'changed_at')) {
                $table->timestamp('changed_at')->nullable();
            }
            if (! Schema::hasColumn('order_status_histories', 'note')) {
                $table->text('note')->nullable();
            }
        });

        if (! Schema::hasIndex('order_status_histories', 'osh_order_changed_at_idx')) {
            Schema::table('order_status_histories', function (Blueprint $table): void {
                $table->index(['order_id', 'changed_at'], 'osh_order_changed_at_idx');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        Schema::table('order_status_histories', function (Blueprint $table): void {
            if (Schema::hasIndex('order_status_histories', 'osh_order_changed_at_idx')) {
                $table->dropIndex('osh_order_changed_at_idx');
            }
            if (Schema::hasColumn('order_status_histories', 'order_id')) {
                $table->dropConstrainedForeignId('order_id');
            }
            if (Schema::hasColumn('order_status_histories', 'changed_by_user_id')) {
                $table->dropConstrainedForeignId('changed_by_user_id');
            }
            foreach (['previous_status', 'new_status', 'changed_at', 'note'] as $column) {
                if (Schema::hasColumn('order_status_histories', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
