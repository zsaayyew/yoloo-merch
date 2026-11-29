<?php

namespace App\Enums;

/** Jenis pengeluaran (FIN-FR-012). Dipakai juga oleh laporan pembelian bahan dan biaya operasional. */
enum ExpenseType: string
{
    case MaterialPurchase = 'material_purchase';
    case Operating = 'operating';

    public function label(): string
    {
        return match ($this) {
            self::MaterialPurchase => 'Pembelian Bahan',
            self::Operating => 'Biaya Operasional',
        };
    }
}
