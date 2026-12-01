<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'customer_name_snapshot')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('customer_name_snapshot', 100)->nullable()->after('customer_id');
            });
        }

        if (! Schema::hasColumn('order_requests', 'customer_name_snapshot')) {
            Schema::table('order_requests', function (Blueprint $table): void {
                $table->string('customer_name_snapshot', 100)->nullable()->after('customer_id');
            });
        }

        DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereNull('orders.customer_name_snapshot')
            ->update(['orders.customer_name_snapshot' => DB::raw('customers.name')]);

        DB::table('order_requests')
            ->join('customers', 'customers.id', '=', 'order_requests.customer_id')
            ->whereNull('order_requests.customer_name_snapshot')
            ->update(['order_requests.customer_name_snapshot' => DB::raw('customers.name')]);
    }

    public function down(): void
    {
        foreach (['orders', 'order_requests'] as $tableName) {
            if (Schema::hasColumn($tableName, 'customer_name_snapshot')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn('customer_name_snapshot'));
            }
        }
    }
};
