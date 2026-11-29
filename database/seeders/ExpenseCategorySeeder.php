<?php

namespace Database\Seeders;

use App\Enums\ExpenseType;
use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

/** Kategori pengeluaran awal. Aman dijalankan berulang (updateOrCreate per nama). */
class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Bahan baku', ExpenseType::MaterialPurchase],
            ['Kemasan', ExpenseType::MaterialPurchase],
            ['Perlengkapan produksi', ExpenseType::MaterialPurchase],
            ['Listrik dan air', ExpenseType::Operating],
            ['Sewa tempat', ExpenseType::Operating],
            ['Transportasi', ExpenseType::Operating],
            ['Pemasaran', ExpenseType::Operating],
            ['Lain-lain', ExpenseType::Operating],
        ];

        foreach ($categories as [$name, $type]) {
            ExpenseCategory::updateOrCreate(['name' => $name], ['type' => $type, 'is_active' => true]);
        }
    }
}
